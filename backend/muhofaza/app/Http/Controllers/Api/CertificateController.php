<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CertificateException;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\PeriodicExam;
use App\Models\User;
use App\Services\CertificatePdf;
use App\Services\CertificateService;
use App\Services\CertificateSmsService;
use App\Support\DocumentKind;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Support\OrgScope;

class CertificateController extends Controller
{
    /** `:noun`/`:Noun` — hujjat turiga qarab (DocumentKind::message). */
    private const NUMBER_MESSAGES = [
        'number.required' => ':Noun raqamini kiriting',
        'number.max'      => 'Raqam 50 belgidan oshmasligi kerak',
        'number.unique'   => 'Bu raqam boshqa :nounga berilgan',
    ];

    public function __construct(
        private CertificateService $certificates,
        private CertificatePdf $pdf,
        private CertificateSmsService $sms,
    ) {
    }

    public function index(Request $request)
    {
        $query = Certificate::with(['employee.organization', 'employee.clientOrganization', 'periodicExam', 'latestSms'])
            ->visibleTo($request->user());

        if ($request->filled('organization_id')) {
            $query->whereHas('periodicExam', fn ($q) => $q->where('organization_id', $request->organization_id));
        }

        if ($request->filled('periodic_exam_id')) {
            $query->where('periodic_exam_id', $request->periodic_exam_id);
        }

        if ($request->filled('kind')) {
            $query->where('kind', $request->kind);
        }

        if ($request->status === 'signed') {
            $query->whereNotNull('signed_path');
        } elseif ($request->status === 'pending_signature') {
            $query->whereNull('signed_path');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('number', 'like', "%{$search}%")
                  ->orWhereHas('employee', fn ($e) => $e->where('full_name', 'like', "%{$search}%"));
            });
        }

        $perPage = min(max((int) $request->input('per_page', 25), 1), 500);

        return response()->json($query->orderByDesc('id')->paginate($perPage));
    }

    public function generate(Request $request)
    {
        $data = $request->validate(['periodic_exam_id' => 'required|exists:periodic_exams,id']);

        $exam = PeriodicExam::with('examType')->findOrFail($data['periodic_exam_id']);
        $this->authorizeExam($request->user(), $exam);

        $counts = ['created' => 0, 'regenerated' => 0, 'skipped_signed' => 0];

        $results = $exam->results()->where('is_passed', true);
        if ($exam->isGuvohnoma()) {
            // Amaliy baho hali kiritilmagan bo'lsa ham guvohnoma yaratiladi (ogohlantirish chiqadi).
            $results->where(fn ($q) => $q->whereNull('practical_grade')->orWhere('practical_grade', '!=', 'unsatisfactory'));
        }

        foreach ($results->with('certificate')->get() as $result) {
            if ($result->certificate?->signed_path) {
                $counts['skipped_signed']++;
                continue;
            }

            $certificate = $this->certificates->issue($result);
            $counts[$certificate->wasRecentlyCreated ? 'created' : 'regenerated']++;
        }

        return response()->json($counts + [
            'warnings' => $this->certificates->missingFieldWarnings($exam),
        ]);
    }

    public function regenerate(Request $request, $id)
    {
        $certificate = Certificate::with('periodicExam', 'examResult')->findOrFail($id);
        $this->authorizeExam($request->user(), $certificate->periodicExam);

        try {
            $certificate = $this->certificates->issue($certificate->examResult);
        } catch (CertificateException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($certificate->fresh(['employee.organization', 'periodicExam']));
    }

    public function print(Request $request)
    {
        $data = $request->validate(['periodic_exam_id' => 'required|exists:periodic_exams,id']);

        $exam = PeriodicExam::findOrFail($data['periodic_exam_id']);
        $this->authorizeExam($request->user(), $exam);

        $kind = $exam->isGuvohnoma() ? DocumentKind::GUVOHNOMA : DocumentKind::CERTIFICATE;

        $certificates = Certificate::where('periodic_exam_id', $exam->id)
            ->where('kind', $kind)
            ->whereNull('signed_path')
            ->whereNotNull('number')
            ->orderBy('id')
            ->get();

        if ($certificates->isEmpty()) {
            return response()->json(['message' => DocumentKind::message($kind, "Chop etish uchun raqamlangan, imzolanmagan :noun yo'q")], 404);
        }

        return response($this->pdf->render($certificates), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"".DocumentKind::filePrefix($kind, true)."-{$exam->id}.pdf\"",
        ]);
    }

    public function download(Request $request, $id)
    {
        $certificate = Certificate::with('periodicExam')->findOrFail($id);
        $this->authorizeExam($request->user(), $certificate->periodicExam);

        $signed = $request->query('type') === 'signed';

        if (! $signed && ! $certificate->number) {
            return response()->json(['message' => DocumentKind::message($certificate->kind, 'Avval :noun raqamini kiriting')], 422);
        }

        $path = $signed ? $certificate->signed_path : $certificate->generated_path;

        if (! $path || ! Storage::disk('local')->exists($path)) {
            return response()->json(['message' => 'Fayl topilmadi'], 404);
        }

        $prefix = DocumentKind::filePrefix($certificate->kind);
        $name = $signed
            ? "{$prefix}-{$certificate->fileLabel()}-imzoli.".pathinfo($path, PATHINFO_EXTENSION)
            : "{$prefix}-{$certificate->fileLabel()}.pdf";

        return Storage::disk('local')->download($path, $name);
    }

    public function updateNumber(Request $request, $id)
    {
        $certificate = Certificate::with('periodicExam')->findOrFail($id);
        $this->authorizeExam($request->user(), $certificate->periodicExam);

        $data = $request->validate([
            'number' => ['required', 'string', 'max:50', Rule::unique('certificates', 'number')
                ->where('organization_id', $certificate->organization_id)
                ->where('kind', $certificate->kind)
                ->ignore($certificate->id)],
        ], array_map(fn ($message) => DocumentKind::message($certificate->kind, $message), self::NUMBER_MESSAGES));

        try {
            $this->certificates->setNumber($certificate, $data['number']);
        } catch (CertificateException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($certificate->fresh(['employee.organization', 'periodicExam']));
    }

    public function updateNumbers(Request $request)
    {
        $data = $request->validate([
            'items'          => 'required|array|min:1',
            'items.*.id'     => 'required|integer|distinct|exists:certificates,id',
            'items.*.number' => 'required|string|max:50|distinct:ignore_case',
        ], $this->requiredNumberMessages($request) + [
            'items.*.number.required' => 'Sertifikat raqamini kiriting',
            'items.*.number.max'      => 'Raqam 50 belgidan oshmasligi kerak',
            'items.*.number.distinct' => "Bu raqam ro'yxatda takrorlangan",
        ]);

        $certificates = Certificate::with('periodicExam')->whereIn('id', array_column($data['items'], 'id'))->get()->keyBy('id');
        $ids = $certificates->keys()->all();
        $errors = [];

        foreach ($data['items'] as $i => $item) {
            $certificate = $certificates[$item['id']];
            $this->authorizeExam($request->user(), $certificate->periodicExam);

            if ($certificate->signed_path) {
                $errors["items.{$i}.number"] = [DocumentKind::message($certificate->kind, "Imzolangan :noun raqamini o'zgartirib bo'lmaydi")];
            } elseif (Certificate::where('organization_id', $certificate->organization_id)->where('kind', $certificate->kind)
                ->where('number', $item['number'])->whereNotIn('id', $ids)->exists()) {
                $errors["items.{$i}.number"] = [DocumentKind::message($certificate->kind, 'Bu raqam boshqa :nounga berilgan')];
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        try {
            $this->certificates->setNumbers(array_map(fn ($item) => [
                'certificate' => $certificates[$item['id']],
                'number'      => $item['number'],
            ], $data['items']));
        } catch (CertificateException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['updated' => count($data['items'])]);
    }

    public function uploadSigned(Request $request, $id)
    {
        $certificate = Certificate::with('periodicExam')->findOrFail($id);
        $this->authorizeExam($request->user(), $certificate->periodicExam);

        // Raqamsiz sertifikatga imzoli nusxa yuklansa, u abadiy qulflanib qoladi (raqamni o'zgartirib bo'lmaydi).
        if (! $certificate->number) {
            return response()->json(['message' => DocumentKind::message($certificate->kind, 'Avval :noun raqamini kiriting')], 422);
        }

        $data = $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        // SMS faqat birinchi imzoli nusxada ketadi; fayl almashtirilsa — qayta yuborilmaydi.
        $wasSigned = (bool) $certificate->signed_path;

        $this->certificates->storeSigned($certificate, $data['file'], $request->user());

        $newSms = ! $wasSigned && $this->sms->isEnabledFor($certificate)
            ? $this->sms->queue($certificate)
            : null;

        // new_sms — shu yuklashda yaratilgan SMS (bo'lmasa null): interfeys eski SMS ni yangi deb ko'rsatmasin.
        return response()->json($certificate->fresh(['employee.organization', 'periodicExam', 'latestSms'])->toArray() + [
            'new_sms' => $newSms?->toArray(),
        ]);
    }

    public function sendSms(Request $request, $id)
    {
        $certificate = Certificate::with('periodicExam')->findOrFail($id);
        $this->authorizeExam($request->user(), $certificate->periodicExam);

        if ($error = $this->sms->manualSendError($certificate)) {
            return response()->json(['message' => $error], 422);
        }

        $this->sms->resend($certificate, $request->user());

        return response()->json($certificate->fresh(['employee.organization', 'periodicExam', 'latestSms']));
    }

    public function destroy(Request $request, $id)
    {
        $certificate = Certificate::with('periodicExam')->findOrFail($id);
        $this->authorizeExam($request->user(), $certificate->periodicExam);

        $certificate->delete();

        return response()->json(['message' => "O'chirildi"]);
    }

    /**
     * Ommaviy raqamlashda bo'sh raqam xabari har qatorda o'sha hujjat turiga qarab chiqadi. Validatsiyadan oldin
     * chaqiriladi — noto'g'ri qatorlar o'tkazib yuboriladi (ular uchun umumiy xabar qoladi).
     *
     * @return array<string, string>
     */
    private function requiredNumberMessages(Request $request): array
    {
        $items = array_filter((array) $request->input('items'), fn ($item) => is_array($item) && is_numeric($item['id'] ?? null));
        $kinds = Certificate::whereIn('id', array_column($items, 'id'))->pluck('kind', 'id');
        $messages = [];

        foreach ($items as $i => $item) {
            if ($kind = $kinds[(int) $item['id']] ?? null) {
                $messages["items.{$i}.number.required"] = DocumentKind::message($kind, ':Noun raqamini kiriting');
            }
        }

        return $messages;
    }

    private function authorizeExam(User $user, PeriodicExam $exam): void
    {
        OrgScope::authorize($user, $exam->organization_id);
    }
}
