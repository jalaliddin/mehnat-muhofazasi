<?php

namespace App\Services;

use App\Jobs\SendSmsMessage;
use App\Models\Certificate;
use App\Models\Organization;
use App\Models\SmsMessage;
use App\Models\User;
use App\Support\DocumentKind;
use Illuminate\Support\Str;

/**
 * Imzoli sertifikat yoki guvohnoma haqida o'quvchiga SMS: telefon, matn, qisqa havola, navbat va yuborish.
 */
class CertificateSmsService
{
    /** Shu holatlardan keyin SMS qo'lda qayta yuborilishi mumkin. */
    public const RESENDABLE = ['failed', 'undelivered', 'skipped'];

    /** Shuncha daqiqadan beri "pending" bo'lsa — fon ishi to'xtab qolgan, qayta yuborish mumkin. */
    public const STALE_PENDING_MINUTES = 10;

    public function __construct(private SmsXabarnoma $gateway)
    {
    }

    /**
     * O'zbekiston raqami: 998XXXXXXXXX. 9 xonali raqamga 998 qo'shiladi; boshqasi — null.
     */
    public static function normalizePhone(?string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $raw);

        if (strlen($digits) === 9) {
            $digits = '998'.$digits;
        }

        return strlen($digits) === 12 && str_starts_with($digits, '998') ? $digits : null;
    }

    /**
     * Familiya va ism (otasining ismisiz) — SMS bitta qismga sig'sin.
     */
    public static function smsName(Certificate $certificate): string
    {
        $name = trim((string) ($certificate->data['full_name'] ?? ''));

        if ($name === '') {
            $name = trim((string) $certificate->employee?->full_name);
        }

        // Bu belgilar GSM-7 da yo'q: bittasi butun SMS ni UCS-2 ga (2 qism narxiga) o'tkazadi.
        $name = str_replace(['‘', '’', 'ʻ', 'ʼ', '`', '´'], "'", $name);
        $words = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY);

        return implode(' ', array_slice($words, 0, 2));
    }

    public function shortUrl(Certificate $certificate): string
    {
        if (! $certificate->short_code) {
            do {
                $code = Str::random(8);
            } while (Certificate::where('short_code', $code)->exists());

            $certificate->update(['short_code' => $code]);
        }

        return rtrim((string) config('app.url'), '/').'/s/'.$certificate->short_code;
    }

    public function text(Certificate $certificate): string
    {
        $name = self::smsName($certificate);

        $noun = $certificate->kind === DocumentKind::GUVOHNOMA ? 'guvohnomangiz' : 'sertifikatingiz';

        return "Tabriklaymiz, {$name}! Imtihondan muvaffaqiyatli o'tdingiz, {$noun} tayyor: ".$this->shortUrl($certificate);
    }

    public function isEnabledFor(Certificate $certificate): bool
    {
        $certificate->loadMissing('periodicExam');

        return (bool) Organization::find($certificate->periodicExam->organization_id)?->sms_enabled;
    }

    /**
     * Qo'lda yuborish mumkin bo'lmasa — sababi, aks holda null.
     */
    public function manualSendError(Certificate $certificate): ?string
    {
        if (! $certificate->signed_path) {
            return DocumentKind::message($certificate->kind, ':Noun hali imzolanmagan');
        }

        if (! $this->isEnabledFor($certificate)) {
            return 'Bu tashkilot uchun SMS xizmati yoqilmagan';
        }

        $latest = $certificate->latestSms()->first();

        if ($latest && ! $this->isResendable($latest)) {
            return 'SMS allaqachon yuborilgan';
        }

        return null;
    }

    public function isResendable(SmsMessage $sms): bool
    {
        if (in_array($sms->status, self::RESENDABLE, true)) {
            return true;
        }

        return $sms->status === 'pending' && $sms->updated_at->lt(now()->subMinutes(self::STALE_PENDING_MINUTES));
    }

    /**
     * Qo'lda yuborish. Oxirgi urinish natijasi noma'lum bo'lsa (provayder id bermagan:
     * timeout, tarmoq, to'xtab qolgan fon ishi) va telefon o'zgarmagan bo'lsa — o'sha qator
     * o'sha Idempotency-Key bilan qayta yuboriladi: SMS aslida ketgan bo'lsa, provayder
     * yangisini yaratmaydi va pul ikki marta yechilmaydi.
     */
    public function resend(Certificate $certificate, User $by): SmsMessage
    {
        $certificate->loadMissing('employee');
        $latest = $certificate->latestSms()->first();
        $phone = self::normalizePhone($certificate->employee?->phone);

        if ($latest
            && $latest->provider_id === null
            && in_array($latest->status, ['failed', 'pending'], true)
            && $phone !== null
            && $latest->phone === $phone) {
            $latest->update(['status' => 'pending', 'error' => null, 'sent_by' => $by->id]);
            SendSmsMessage::dispatchAfterResponse($latest->id);

            return $latest;
        }

        return $this->queue($certificate, $by);
    }

    /**
     * Jurnalga yozadi; telefon to'g'ri bo'lsa javobdan keyin yuboradi.
     */
    public function queue(Certificate $certificate, ?User $by = null): SmsMessage
    {
        $certificate->loadMissing('employee', 'periodicExam');
        $raw = $certificate->employee?->phone;
        $phone = self::normalizePhone($raw);

        $error = match (true) {
            trim((string) $raw) === '' => "Telefon raqami yo'q",
            $phone === null            => "Telefon raqami noto'g'ri",
            default                    => null,
        };

        $sms = SmsMessage::create([
            'organization_id' => $certificate->periodicExam->organization_id,
            'certificate_id'  => $certificate->id,
            'phone'           => $phone,
            'text'            => $this->text($certificate),
            'status'          => $error ? 'skipped' : 'pending',
            'error'           => $error,
            'sent_by'         => $by?->id,
            'idempotency_key' => $error ? null : (string) Str::ulid(),
        ]);

        if (! $error) {
            SendSmsMessage::dispatchAfterResponse($sms->id);
        }

        return $sms;
    }

    public function deliver(SmsMessage $sms): void
    {
        if ($sms->status !== 'pending') {
            return;
        }

        $key = $sms->idempotency_key ?: "muhofaza-sms-{$sms->id}";
        $result = $this->gateway->send($sms->phone, $sms->text, $key, "sms-{$sms->id}");

        $sms->update([
            'provider_id' => $result->providerId,
            'status'      => $result->status,
            'parts'       => $result->parts,
            'error'       => $result->error,
            'sent_at'     => $result->ok ? now() : null,
        ]);
    }
}
