<?php

namespace App\Services;

use App\Exceptions\CertificateException;
use App\Models\Certificate;
use App\Models\CertificateSetting;
use App\Models\ExamResult;
use App\Models\PeriodicExam;
use App\Models\User;
use App\Support\DocumentKind;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CertificateService
{
    use DetectsConcurrencyErrors;

    private const ALLOCATION_ATTEMPTS = 3;

    private const REFRESH_FAILED = "Guvohnomani yangilab bo'lmadi. Sertifikatlar sahifasida tekshiring.";

    public function __construct(private CertificatePdf $pdf)
    {
    }

    /**
     * Natija uchun hujjat (guruh turiga qarab sertifikat yoki guvohnoma) yaratadi yoki (imzolanmagan bo'lsa)
     * ma'lumotini yangilaydi. Yangi hujjat raqamsiz va PDF'siz bo'ladi — raqamni admin kiritadi (setNumber),
     * PDF shunda chiziladi. Raqam, ro'yxat raqami va public_code qayta yaratishda o'zgarmaydi.
     */
    public function issue(ExamResult $result): Certificate
    {
        $kind = $result->periodicExam->isGuvohnoma() ? DocumentKind::GUVOHNOMA : DocumentKind::CERTIFICATE;

        if (! $result->qualifiesForDocument()) {
            throw new CertificateException($result->is_passed
                ? 'Amaliy baho qoniqarsiz — guvohnoma berilmaydi'
                : DocumentKind::message($kind, 'Natija qoniqarsiz — :noun berilmaydi'));
        }

        $certificate = Certificate::where('exam_result_id', $result->id)->first();

        if ($certificate?->signed_path) {
            throw new CertificateException(DocumentKind::message($kind, "Imzolangan :nounni qayta yaratib bo'lmaydi"));
        }

        $data = $this->buildData($result);

        if (! $certificate) {
            // Parallel so'rov shu natijaga hujjatni allaqachon yaratgan bo'lsa, o'shani qaytaradi.
            $certificate = $this->createWithNumbers($result, $kind, $data);

            if ($certificate->signed_path) {
                throw new CertificateException(DocumentKind::message($kind, "Imzolangan :nounni qayta yaratib bo'lmaydi"));
            }
        }

        if (! $certificate->wasRecentlyCreated) {
            // Ma'lumot o'zgarmagan va PDF joyida bo'lsa, qayta chizish shart emas (ommaviy yaratish tez bo'ladi).
            if ($certificate->data == $data && $this->hasFreshPdf($certificate)) {
                return $certificate;
            }

            $certificate->data = $data;
        }

        // Raqamli hujjatda yangi ma'lumot PDF chizilgandan keyingina saqlanadi: chizish yiqilsa bazada eski
        // ma'lumot qoladi va keyingi qayta yaratish eski PDF'ni "yangi" deb o'tkazib yubormaydi.
        if ($certificate->number) {
            $this->renderPdf($certificate);
        }

        $certificate->save();

        return $certificate;
    }

    /**
     * Xodim rasmi o'zgargach uning imzolanmagan guvohnomalarini yangilaydi (rasm suratda, raqamli bo'lsa PDF qayta chiziladi).
     * Imzolangan yoki endi mos kelmaydigan hujjat rasm so'rovini yiqitmaydi; chizish yiqilsa xato log'ga
     * yoziladi va ogohlantirish qaytadi (rasm allaqachon saqlangan).
     */
    public function refreshForEmployee(\App\Models\Employee $employee): ?string
    {
        $warning = null;

        $results = ExamResult::with(['periodicExam', 'employee', 'certificate'])
            ->where('employee_id', $employee->id)
            ->whereHas('certificate', fn ($q) => $q->where('kind', DocumentKind::GUVOHNOMA)->whereNull('signed_path'))
            ->get();

        foreach ($results as $result) {
            if (! $result->qualifiesForDocument()) {
                continue;
            }

            try {
                $this->issue($result);
            } catch (CertificateException) {
                // bu hujjat yangilanmaydi, qolganlari yangilanadi
            } catch (Throwable $e) {
                report($e);
                $warning = self::REFRESH_FAILED;
            }
        }

        return $warning;
    }

    /**
     * Hujjat raqamini qo'lda belgilaydi va PDF ni shu raqam bilan chizadi.
     * Raqam tashkilot ichida har bir tur (sertifikat/guvohnoma) uchun alohida yagona.
     */
    public function setNumber(Certificate $certificate, string $number): Certificate
    {
        $number = trim($number);
        $kind = $certificate->kind ?: DocumentKind::CERTIFICATE;

        if ($certificate->signed_path) {
            throw new CertificateException(DocumentKind::message($kind, "Imzolangan :noun raqamini o'zgartirib bo'lmaydi"));
        }

        if (Certificate::where('organization_id', $certificate->organization_id)->where('kind', $kind)
            ->where('number', $number)->where('id', '!=', $certificate->id)->exists()) {
            throw new CertificateException(DocumentKind::message($kind, 'Bu raqam boshqa :nounga berilgan'));
        }

        try {
            $certificate->update(['number' => $number]);
        } catch (UniqueConstraintViolationException) {
            throw new CertificateException(DocumentKind::message($kind, 'Bu raqam boshqa :nounga berilgan'));
        }

        $this->refreshData($certificate);
        $this->renderPdf($certificate);

        return $certificate;
    }

    /**
     * Bir nechta sertifikatga raqamni bitta tranzaksiyada beradi. Avval hammasining raqami bo'shatiladi —
     * shunda o'zaro almashtirish (A↔B) unique indeksga urilmaydi. PDF'lar tranzaksiyadan keyin chiziladi.
     *
     * @param  list<array{certificate: Certificate, number: string}>  $items
     */
    public function setNumbers(array $items): void
    {
        foreach ($items as $item) {
            if ($item['certificate']->signed_path) {
                throw new CertificateException(DocumentKind::message(
                    $item['certificate']->kind ?: DocumentKind::CERTIFICATE,
                    "Imzolangan :noun raqamini o'zgartirib bo'lmaydi",
                ));
            }
        }

        $current = null;

        try {
            DB::transaction(function () use ($items, &$current) {
                $ids = array_map(fn ($item) => $item['certificate']->id, $items);
                Certificate::whereIn('id', $ids)->update(['number' => null]);

                // Model "o'zgarmagan" deb UPDATE'ni o'tkazib yubormasligi uchun to'g'ridan-to'g'ri so'rov bilan yoziladi
                // (bazada raqam hozirgina bo'shatildi, modelda esa eski qiymat turibdi).
                foreach ($items as $item) {
                    $current = $item['certificate'];
                    $number = trim($item['number']);
                    Certificate::whereKey($item['certificate']->id)->update(['number' => $number]);
                    $item['certificate']->number = $number;
                    $item['certificate']->syncOriginalAttribute('number');
                }
            });
        } catch (UniqueConstraintViolationException) {
            // Xabar raqami to'qnashgan hujjat turiga qarab.
            throw new CertificateException(DocumentKind::message(
                $current?->kind ?: DocumentKind::CERTIFICATE,
                'Bu raqam boshqa :nounga berilgan',
            ));
        }

        foreach ($items as $item) {
            $this->refreshData($item['certificate']);
            $this->renderPdf($item['certificate']);
        }
    }

    /**
     * Raqam berilayotganda PDF davriy imtihonning hozirgi sozlamalari (sertifikat turi, kurs sanalari va h.k.)
     * bilan chizilishi uchun ma'lumot surati yangilanadi — sertifikat test paytida, tur tanlanmasdan oldin
     * yaratilgan bo'lishi mumkin. Faqat imzolanmagan sertifikatlar uchun chaqiriladi.
     */
    private function refreshData(Certificate $certificate): void
    {
        $certificate->update(['data' => $this->buildData($certificate->examResult()->firstOrFail())]);
    }

    /**
     * Guruh turi o'zgargandan keyin imzolanmagan hujjatlarni yangi turga o'tkazadi: tur beriladi, raqam va PDF
     * bekor qilinadi, ma'lumot surati qayta quriladi. Yangi turda hujjat berilmaydigan natijaning hujjati
     * o'chiriladi. Chaqiruvchi tranzaksiya ichida chaqiradi.
     * Eski PDF fayllari tranzaksiya muvaffaqiyatli tugagandan keyin o'chiriladi.
     */
    public function switchKind(PeriodicExam $exam): void
    {
        DB::transaction(function () use ($exam) {
            $stale = [];

            // Guruhning hamma hujjati qulflanadi: imzolangan hujjat bo'lsa tur o'zgarmaydi (update ham qaytariladi).
            $all = Certificate::where('periodic_exam_id', $exam->id)->with('examResult')->lockForUpdate()->get();

            if ($all->contains(fn ($c) => $c->signed_path)) {
                throw ValidationException::withMessages([
                    'document_kind' => ["Imzolangan hujjatlar bor — hujjat turini o'zgartirib bo'lmaydi"],
                ]);
            }

            foreach ($all as $certificate) {
                if ($certificate->generated_path) {
                    $stale[] = $certificate->generated_path;
                }

                if (! $certificate->examResult->qualifiesForDocument()) {
                    // Query orqali: model hodisasi faylni tranzaksiya tugashidan oldin o'chirib yubormasin.
                    Certificate::whereKey($certificate->id)->delete();

                    continue;
                }

                $certificate->update([
                    'kind'           => $exam->document_kind,
                    'number'         => null,
                    'generated_path' => null,
                    'data'           => $this->buildData($certificate->examResult),
                ]);
            }

            if ($stale) {
                DB::afterCommit(fn () => Storage::disk('local')->delete($stale));
            }
        });
    }

    /**
     * Natija bahosi saqlangandan keyin guvohnomani moslaydi (sertifikat guruhida hech narsa qilmaydi):
     * amaliy baho qoniqarsiz bo'lsa imzolanmagan guvohnoma fayllari bilan o'chiriladi, imzolangani qoladi va
     * ogohlantirish qaytadi; aks holda imzolanmaganining ma'lumoti yangilanadi (raqamli bo'lsa PDF qayta chiziladi).
     * Nazariy baho qoniqarsiz bo'lsa hujjatga tegilmaydi (avvalgi qoida). Natija baribir saqlanishi kerak —
     * shuning uchun istisno tashlamaydi: xato log'ga yoziladi va ogohlantirish qaytadi.
     */
    public function syncForResult(ExamResult $result): ?string
    {
        try {
            if (! $result->periodicExam?->isGuvohnoma()) {
                return null;
            }

            $certificate = Certificate::where('exam_result_id', $result->id)->first();

            if (! $certificate) {
                return null;
            }

            if ($result->practical_grade === 'unsatisfactory') {
                if ($certificate->signed_path) {
                    return "Imzolangan guvohnoma bor — kerak bo'lsa qo'lda o'chiring";
                }

                $certificate->delete();

                return null;
            }

            if (! $certificate->signed_path && $result->qualifiesForDocument()) {
                $this->issue($result);
            }
        } catch (Throwable $e) {
            report($e);

            return self::REFRESH_FAILED;
        }

        return null;
    }

    private function hasFreshPdf(Certificate $certificate): bool
    {
        return $certificate->generated_path && Storage::disk('local')->exists($certificate->generated_path);
    }

    /**
     * PDF raqam bo'yicha emas, ID bo'yicha saqlanadi — qo'lda kiritilgan raqamda "/" yoki bo'sh joy bo'lishi mumkin.
     */
    private function renderPdf(Certificate $certificate): void
    {
        $path = "certificates/generated/{$certificate->id}.pdf";
        Storage::disk('local')->put($path, $this->pdf->render([$certificate]));

        if ($certificate->generated_path && $certificate->generated_path !== $path) {
            Storage::disk('local')->delete($certificate->generated_path);
        }

        $certificate->update(['generated_path' => $path]);
    }

    public function buildData(ExamResult $result): array
    {
        $result->loadMissing('employee', 'periodicExam.examType', 'periodicExam.certificateType');
        $exam = $result->periodicExam;
        $settings = CertificateSetting::forOrganization((int) $exam->organization_id);

        if ($exam->isGuvohnoma()) {
            return $this->buildGuvohnomaData($result, $exam, $settings);
        }

        $type = $exam->examType;
        $certificateType = $exam->certificateType;

        return [
            'full_name'             => $result->employee->full_name,
            'institution_name'      => $settings->institution_name,
            'program_name'          => $type->program_name ?: $type->name,
            'training_hours'        => $certificateType?->hours,
            'course_start_date'     => $exam->course_start_date?->toDateString(),
            'course_end_date'       => $exam->course_end_date?->toDateString(),
            'commission_chair_name' => $settings->commission_chair_name,
            'director_name'         => $settings->director_name,
            'inspector_name'        => $settings->inspector_name,
            'city'                  => $settings->city,
            'issue_date'            => $result->created_at->toDateString(),
            'certificate_type_name' => $certificateType?->name,
            'title_text'            => $certificateType?->title_text,
            'course_text'           => $certificateType?->course_text,
        ];
    }

    /**
     * Guvohnoma surati (spec 4.5). Berilgan sana — bayonnoma sanasi, u bo'lmasa natija sanasi.
     * Rasm yo'li ham suratda: rasm almashsa issue() buni sezib PDF'ni qayta chizadi.
     */
    private function buildGuvohnomaData(ExamResult $result, PeriodicExam $exam, CertificateSetting $settings): array
    {
        $protocolDate = $exam->protocol_date?->toDateString();

        return [
            'full_name'          => $result->employee->full_name,
            'institution_name'   => $settings->institution_name,
            'course_start_date'  => $exam->course_start_date?->toDateString(),
            'course_end_date'    => $exam->course_end_date?->toDateString(),
            'profession'         => $exam->profession,
            'qualification_rank' => $exam->qualification_rank,
            'theory_hours'       => $exam->theory_hours,
            'practical_hours'    => $exam->practical_hours,
            'theory_grade'       => $result->grade,
            'practical_grade'    => $result->practical_grade,
            'protocol_number'    => $exam->protocol_number,
            'protocol_date'      => $protocolDate,
            'issue_date'         => $protocolDate ?? $result->created_at->toDateString(),
            'photo_path'         => $result->employee->photo_path,
        ];
    }

    public function storeSigned(Certificate $certificate, UploadedFile $file, User $by): Certificate
    {
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        $name = "{$certificate->id}-".Str::random(8).".{$extension}";
        $path = $file->storeAs('certificates/signed', $name, 'local');

        if ($certificate->signed_path && $certificate->signed_path !== $path) {
            Storage::disk('local')->delete($certificate->signed_path);
        }

        $certificate->update([
            'signed_path' => $path,
            'signed_at'   => now(),
            'signed_by'   => $by->id,
        ]);

        return $certificate;
    }

    /**
     * @return list<string>
     */
    public function missingFieldWarnings(PeriodicExam $exam): array
    {
        $exam->loadMissing('examType');
        $warnings = [];

        if (! $exam->course_start_date || ! $exam->course_end_date) {
            $warnings[] = 'Kurs sanalari kiritilmagan';
        }

        $settings = CertificateSetting::forOrganization((int) $exam->organization_id);
        array_push($warnings, ...($exam->isGuvohnoma()
            ? $this->guvohnomaWarnings($exam, $settings)
            : $this->certificateWarnings($exam, $settings)));

        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (config('app.env') === 'production' && in_array($host, [null, 'localhost', '127.0.0.1', '::1'], true)) {
            $warnings[] = "APP_URL localhost'ga qaragan — QR kod ishlamaydi. Serverda APP_URL ni sayt domeniga sozlang";
        }

        return $warnings;
    }

    /**
     * @return list<string>
     */
    private function certificateWarnings(PeriodicExam $exam, CertificateSetting $settings): array
    {
        $warnings = [];

        if (! $exam->certificate_type_id) {
            $warnings[] = 'Sertifikat turi tanlanmagan';
        }

        foreach (CertificateSetting::FIELDS as $field) {
            if (blank($settings->{$field})) {
                $warnings[] = "Sertifikat sozlamalari to'ldirilmagan";
                break;
            }
        }

        return $warnings;
    }

    /**
     * Guvohnoma faqat sozlamalardagi muassasa nomini ishlatadi; amaliy baho — guvohnoma oladiganlar orasida sanaladi.
     *
     * @return list<string>
     */
    private function guvohnomaWarnings(PeriodicExam $exam, CertificateSetting $settings): array
    {
        $warnings = [];

        if (blank($exam->profession)) {
            $warnings[] = 'Kasb kiritilmagan';
        }

        if (blank($exam->qualification_rank)) {
            $warnings[] = 'Razryad kiritilmagan';
        }

        if (blank($exam->theory_hours) || blank($exam->practical_hours)) {
            $warnings[] = 'Nazariy yoki amaliy soat kiritilmagan';
        }

        if (blank($exam->protocol_number) || ! $exam->protocol_date) {
            $warnings[] = 'Bayonnoma raqami yoki sanasi kiritilmagan';
        }

        $withoutPractical = $exam->results()->where('is_passed', true)->whereNull('practical_grade')->count();
        if ($withoutPractical > 0) {
            $warnings[] = "Amaliy baho kiritilmagan: {$withoutPractical} ta o'quvchi";
        }

        if (blank($settings->institution_name)) {
            $warnings[] = 'Muassasa nomi kiritilmagan (Sertifikat sozlamalari)';
        }

        return $warnings;
    }

    /**
     * Yangi hujjat: faqat ro'yxatdan o'tish raqami avtomatik beriladi (№ ni admin qo'lda kiritadi).
     */
    private function createWithNumbers(ExamResult $result, string $kind, array $data): Certificate
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($result, $kind, $data) {
                    $registration = (int) Certificate::lockForUpdate()->max('registration_number') + 1;

                    return Certificate::create([
                        'kind'                => $kind,
                        'organization_id'     => $result->periodicExam->organization_id,
                        'exam_result_id'      => $result->id,
                        'employee_id'         => $result->employee_id,
                        'periodic_exam_id'    => $result->periodic_exam_id,
                        'registration_number' => $registration,
                        'public_code'         => Str::random(32),
                        'data'                => $data,
                    ]);
                });
            } catch (Throwable $e) {
                // Raqam uchun poyga: MySQL odatda deadlock (40001) beradi, ba'zan unique buzilishi.
                if (! $e instanceof UniqueConstraintViolationException && ! $this->causedByConcurrencyError($e)) {
                    throw $e;
                }

                $existing = Certificate::where('exam_result_id', $result->id)->first();
                if ($existing) {
                    return $existing;
                }

                if ($attempt >= self::ALLOCATION_ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }
}
