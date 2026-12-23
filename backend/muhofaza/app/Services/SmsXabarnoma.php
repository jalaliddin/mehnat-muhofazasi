<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * smsxabarnoma.uz HTTP API mijozi (https://smsxabarnoma.uz/docs).
 * Barcha SMS bitta platforma kaliti (SMSXABARNOMA_API_KEY) bilan yuboriladi.
 */
class SmsXabarnoma
{
    private const STATUS_MAP = [
        'PENDING_REVIEW' => 'queued',
        'QUEUED'         => 'queued',
        'ASSIGNED'       => 'queued',
        'SENT'           => 'sent',
        'DELIVERED'      => 'delivered',
        'UNDELIVERED'    => 'undelivered',
        'FAILED'         => 'failed',
    ];

    // Xato javob tanasining aniq shakli hujjatlanmagan — kod matndan qidiriladi.
    private const ERROR_CODES = [
        'INSUFFICIENT_BALANCE' => 'SMS balansi yetarli emas',
        'SUBSCRIPTION_UNPAID'  => "SMS xizmati to'lovi o'tmagan",
        'CONTENT_BLOCKED'      => "SMS matni moderatsiyadan o'tmadi",
        'ACCOUNT_BLOCKED'      => 'SMS hisobi bloklangan',
    ];

    public function send(string $phone, string $text, string $idempotencyKey, string $externalId): SmsResult
    {
        $key = (string) config('services.smsxabarnoma.key');

        if ($key === '') {
            return SmsResult::failed('SMS API kaliti sozlanmagan');
        }

        $body = ['phone' => $phone, 'text' => $text, 'externalId' => $externalId];

        if ($callbackUrl = self::callbackUrl()) {
            $body['callbackUrl'] = $callbackUrl;
        }

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->withHeaders(['X-API-Key' => $key, 'Idempotency-Key' => $idempotencyKey])
                ->post(rtrim((string) config('services.smsxabarnoma.url'), '/').'/sms/send', $body);
        } catch (ConnectionException $e) {
            Log::warning('smsxabarnoma: ulanib bo\'lmadi', ['external_id' => $externalId, 'error' => $e->getMessage()]);

            return SmsResult::failed("SMS xizmatiga ulanib bo'lmadi");
        }

        if ($response->successful()) {
            return new SmsResult(
                true,
                providerId: $response->json('id') !== null ? (string) $response->json('id') : null,
                status: self::mapStatus($response->json('status')),
                parts: $response->json('parts') !== null ? (int) $response->json('parts') : null,
            );
        }

        $error = $this->errorMessage($response->status(), $response->body());
        Log::warning('smsxabarnoma: xato javob', [
            'external_id' => $externalId,
            'status'      => $response->status(),
            'body'        => mb_substr($response->body(), 0, 500),
        ]);

        return SmsResult::failed($error);
    }

    public static function mapStatus(?string $providerStatus): string
    {
        return self::STATUS_MAP[$providerStatus] ?? 'queued';
    }

    /**
     * Webhook yo'lidagi maxfiy qism: provayder so'rovni imzolamaydi, shuning uchun
     * manzilni faqat biz va provayder biladi. APP_KEY dan olinadi.
     */
    public static function callbackToken(): string
    {
        return substr(hash_hmac('sha256', 'smsxabarnoma-callback', (string) config('app.key')), 0, 32);
    }

    /**
     * Faqat ochiq HTTPS manzilda (prod) — lokal muhitda provayder bizga yetib kela olmaydi.
     */
    public static function callbackUrl(): ?string
    {
        $appUrl = rtrim((string) config('app.url'), '/');

        if (! str_starts_with($appUrl, 'https://')) {
            return null;
        }

        return $appUrl.'/api/public/sms/callback/'.self::callbackToken();
    }

    private function errorMessage(int $status, string $body): string
    {
        foreach (self::ERROR_CODES as $code => $message) {
            if (str_contains($body, $code)) {
                return $message;
            }
        }

        if ($status === 401) {
            return "SMS API kaliti noto'g'ri";
        }

        return "SMS xizmati xatosi (HTTP {$status})";
    }
}
