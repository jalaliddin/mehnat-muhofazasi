<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\PeriodicExam;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use App\Models\ExamType;
use App\Models\Order;
use App\Support\OrgScope;
use App\Services\CertificateService;
use Illuminate\Support\Facades\DB;

class PeriodicExamController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = PeriodicExam::with([
            'organization', 'examType', 'order', 'creator', 'certificateType',
            // Tahrirlash shaklida tanlangan xodimlar ko'rinishi uchun — faqat ID'lar.
            'employees' => fn ($q) => $q->select('employees.id'),
        ])->withCount([
            'results', 'certificates',
            'certificates as numbered_certificates_count' => fn ($q) => $q->whereNotNull('number'),
        ]);

        OrgScope::apply($query, $user);

        if ($request->has('organization_id')) {
            $query->where('organization_id', $request->organization_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('exam_type_id')) {
            $query->where('exam_type_id', $request->exam_type_id);
        }

        return response()->json($query->orderByDesc('exam_date')->get());
    }

    public function show(Request $request, $id)
    {
        $exam = PeriodicExam::with(['organization', 'examType', 'order', 'creator', 'employees', 'certificateType'])->findOrFail($id);
        OrgScope::authorize($request->user(), $exam->organization_id);

        return response()->json($exam);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'organization_id' => 'nullable|exists:organizations,id',
            'exam_type_id'    => 'required|exists:exam_types,id',
            'order_id'        => 'nullable|exists:orders,id',
            'title'           => 'required|string|max:255',
            'exam_date'       => 'required|date',
            'frequency_months' => 'required|integer|min:1',
            'status'           => 'nullable|in:planned,in_progress,completed',
            ...$this->courseDateRules($request->input('course_start_date')),
            ...self::PARTICIPANT_RULES,
            ...self::GUVOHNOMA_RULES,
        ]);

        $data['organization_id'] = OrgScope::resolveForCreate($request->user(), $data['organization_id'] ?? null);
        $this->assertReferencesBelong($data['organization_id'], (int) $data['exam_type_id'], $data['order_id'] ?? null);
        $employeeIds = $this->pullParticipants($data, (int) $data['organization_id']);

        $examDate = Carbon::parse($data['exam_date']);
        $data['next_exam_date'] = $examDate->copy()->addMonths((int) $data['frequency_months']);
        $data['created_by'] = $request->user()->id;
        $data['status'] = $data['status'] ?? 'planned';

        $exam = PeriodicExam::create($data);
        $exam->employees()->sync($employeeIds ?? []);

        return response()->json($exam->load(['organization', 'examType', 'order', 'creator', 'certificateType']), 201);
    }

    public function update(Request $request, $id)
    {
        $exam = PeriodicExam::findOrFail($id);
        OrgScope::authorize($request->user(), $exam->organization_id);

        $data = $request->validate([
            'organization_id' => 'sometimes|exists:organizations,id',
            'exam_type_id'    => 'sometimes|exists:exam_types,id',
            'order_id'        => 'nullable|exists:orders,id',
            'title'           => 'sometimes|string|max:255',
            'exam_date'       => 'sometimes|date',
            'frequency_months' => 'sometimes|integer|min:1',
            'status'           => 'sometimes|in:planned,in_progress,completed',
            ...$this->courseDateRules(
                $request->exists('course_start_date')
                    ? $request->input('course_start_date')
                    : $exam->course_start_date?->toDateString()
            ),
            ...self::PARTICIPANT_RULES,
            ...self::GUVOHNOMA_RULES,
        ]);

        if (isset($data['organization_id'])) {
            OrgScope::authorize($request->user(), (int) $data['organization_id']);
            OrgScope::assertUnchanged((int) $data['organization_id'], (int) $exam->organization_id);
        }
        $this->assertReferencesBelong(
            (int) ($data['organization_id'] ?? $exam->organization_id),
            (int) ($data['exam_type_id'] ?? $exam->exam_type_id),
            array_key_exists('order_id', $data) ? $data['order_id'] : $exam->order_id,
        );
        $employeeIds = $this->pullParticipants($data, (int) ($data['organization_id'] ?? $exam->organization_id));

        if (isset($data['exam_date']) || isset($data['frequency_months'])) {
            $examDate = Carbon::parse($data['exam_date'] ?? $exam->exam_date);
            $months = (int) ($data['frequency_months'] ?? $exam->frequency_months);
            $data['next_exam_date'] = $examDate->copy()->addMonths($months);
        }

        $switchKind = isset($data['document_kind']) && $data['document_kind'] !== $exam->document_kind;

        if ($switchKind && $exam->certificates()->whereNotNull('signed_path')->exists()) {
            throw ValidationException::withMessages([
                'document_kind' => ["Imzolangan hujjatlar bor — hujjat turini o'zgartirib bo'lmaydi"],
            ]);
        }

        DB::transaction(function () use ($exam, $data, $switchKind) {
            $exam->update($data);

            if ($switchKind) {
                app(CertificateService::class)->switchKind($exam);
            }
        });

        // employee_ids yuborilmagan bo'lsa (masalan, faqat nom o'zgartirilsa) ishtirokchilarga tegilmaydi.
        if ($employeeIds !== null) {
            $exam->employees()->sync($employeeIds);
        }

        return response()->json($exam->load(['organization', 'examType', 'order', 'creator', 'certificateType']));
    }

    public function destroy(Request $request, $id)
    {
        $exam = PeriodicExam::findOrFail($id);
        OrgScope::authorize($request->user(), $exam->organization_id);
        $exam->delete();

        return response()->json(['message' => 'Deleted']);
    }

    public function start(Request $request, $id)
    {
        $exam = PeriodicExam::findOrFail($id);
        OrgScope::authorize($request->user(), $exam->organization_id);
        $exam->update(['status' => 'in_progress']);

        return response()->json($exam);
    }

    public function complete(Request $request, $id)
    {
        $exam = PeriodicExam::findOrFail($id);
        OrgScope::authorize($request->user(), $exam->organization_id);
        $exam->update(['status' => 'completed']);

        return response()->json($exam);
    }

    public function examEmployees(Request $request, $id)
    {
        $exam = PeriodicExam::with('employees.department', 'employees.position')->findOrFail($id);
        OrgScope::authorize($request->user(), $exam->organization_id);

        return response()->json($exam->employees);
    }

    private const GUVOHNOMA_RULES = [
        'document_kind'      => 'sometimes|in:certificate,guvohnoma',
        'profession'         => 'nullable|string|max:255',
        'qualification_rank' => 'nullable|string|max:50',
        'theory_hours'       => 'nullable|integer|min:1|max:2000',
        'practical_hours'    => 'nullable|integer|min:1|max:2000',
        'protocol_number'    => 'nullable|string|max:50',
        'protocol_date'      => 'nullable|date',
    ];

    /**
     * Kurs tugash sanasi boshlanish sanasidan oldin bo'lmasligi kerak. Boshlanish sanasi so'rovda
     * bo'lmasa (faqat tugash sanasi yangilansa), bazadagi qiymat bilan solishtiriladi.
     */
    private const PARTICIPANT_RULES = [
        'employee_ids'   => 'sometimes|array',
        'employee_ids.*' => 'integer|distinct|exists:employees,id',
    ];

    /**
     * Ishtirokchilar ro'yxatini $data dan ajratib oladi va ularning imtihon tashkilotiga tegishliligini tekshiradi.
     * Kalit yuborilmagan bo'lsa null qaytaradi.
     *
     * @return list<int>|null
     */
    private function pullParticipants(array &$data, int $organizationId): ?array
    {
        if (! array_key_exists('employee_ids', $data)) {
            return null;
        }

        $ids = array_values(array_unique(array_map('intval', $data['employee_ids'] ?? [])));
        unset($data['employee_ids']);

        $foreign = Employee::whereIn('id', $ids)->where('organization_id', '!=', $organizationId)->exists();
        if ($foreign) {
            throw ValidationException::withMessages([
                'employee_ids' => ["Xodimlar imtihon tashkilotiga tegishli bo'lishi kerak"],
            ]);
        }

        return $ids;
    }

    private function courseDateRules(?string $start): array
    {
        $endRules = ['nullable', 'date'];

        if ($start && strtotime($start) !== false) {
            $endRules[] = 'after_or_equal:'.$start;
        }

        return [
            'course_start_date'   => 'nullable|date',
            'course_end_date'     => $endRules,
            'certificate_type_id' => 'nullable|integer|exists:certificate_types,id',
        ];
    }

    /**
     * Imtihon turi va buyruq imtihon tashkilotiga tegishli bo'lishi shart.
     */
    private function assertReferencesBelong(int $organizationId, int $examTypeId, $orderId): void
    {
        OrgScope::assertSameOrganization('exam_type_id', ExamType::whereKey($examTypeId)->value('organization_id'), $organizationId, 'Imtihon turi imtihon tashkilotiga tegishli emas');
        if ($orderId) {
            OrgScope::assertSameOrganization('order_id', Order::whereKey($orderId)->value('organization_id'), $organizationId, 'Buyruq imtihon tashkilotiga tegishli emas');
        }
    }
}
