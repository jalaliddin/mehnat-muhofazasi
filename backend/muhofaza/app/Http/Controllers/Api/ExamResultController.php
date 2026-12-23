<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamResult;
use Illuminate\Http\Request;
use App\Models\PeriodicExam;
use App\Models\Employee;
use App\Models\Order;
use App\Services\CertificateService;
use App\Support\OrgScope;

class ExamResultController extends Controller
{
    public function __construct(private CertificateService $certificates)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = ExamResult::with(['periodicExam.organization', 'employee.clientOrganization', 'employee.position', 'order', 'certificate']);

        OrgScope::applyVia($query, $user, 'periodicExam');

        if ($request->has('periodic_exam_id')) {
            $query->where('periodic_exam_id', $request->periodic_exam_id);
        }

        if ($request->has('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->has('grade')) {
            $query->where('grade', $request->grade);
        }

        return response()->json($query->get());
    }

    public function show($id)
    {
        $result = ExamResult::with(['periodicExam', 'employee', 'order'])->findOrFail($id);
        OrgScope::authorize(request()->user(), $result->periodicExam->organization_id);

        return response()->json($result);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'periodic_exam_id' => 'required|exists:periodic_exams,id',
            'employee_id'      => 'required|exists:employees,id',
            'order_id'         => 'nullable|exists:orders,id',
            'grade'            => 'required|in:excellent,good,satisfactory,unsatisfactory',
            'practical_grade'  => 'nullable|in:excellent,good,satisfactory,unsatisfactory',
            'score'            => 'nullable|numeric|min:0|max:100',
            'notes'            => 'nullable|string',
            'retake_exam_id'   => 'nullable|exists:periodic_exams,id',
        ]);

        $this->assertBelongsToExam($request->user(), (int) $data['periodic_exam_id'], (int) $data['employee_id'], $data['order_id'] ?? null);
        $data = $this->setPassedStatus($data);
        $result = ExamResult::create($data);
        $this->syncDocument($result, $data);

        return response()->json($result->load(['periodicExam', 'employee', 'order']), 201);
    }

    public function update(Request $request, $id)
    {
        $result = ExamResult::with('periodicExam')->findOrFail($id);
        OrgScope::authorize($request->user(), $result->periodicExam->organization_id);

        $data = $request->validate([
            'periodic_exam_id' => 'sometimes|exists:periodic_exams,id',
            'employee_id'      => 'sometimes|exists:employees,id',
            'order_id'         => 'nullable|exists:orders,id',
            'grade'            => 'sometimes|in:excellent,good,satisfactory,unsatisfactory',
            'practical_grade'  => 'nullable|in:excellent,good,satisfactory,unsatisfactory',
            'score'            => 'nullable|numeric|min:0|max:100',
            'notes'            => 'nullable|string',
            'retake_exam_id'   => 'nullable|exists:periodic_exams,id',
        ]);

        $this->assertBelongsToExam(
            $request->user(),
            (int) ($data['periodic_exam_id'] ?? $result->periodic_exam_id),
            (int) ($data['employee_id'] ?? $result->employee_id),
            array_key_exists('order_id', $data) ? $data['order_id'] : $result->order_id,
        );
        $data = $this->setPassedStatus($data);
        $result->update($data);
        $warning = $this->syncDocument($result, $data);

        return response()->json([
            ...$result->load(['periodicExam', 'employee', 'order'])->toArray(),
            'warning' => $warning,
        ]);
    }

    public function destroy($id)
    {
        $result = ExamResult::with('periodicExam')->findOrFail($id);
        $user = request()->user();

        // Natija o'chirilsa uning sertifikati va imzoli skani ham o'chadi — operator faqat o'z tashkilotiniki.
        OrgScope::authorize($user, $result->periodicExam->organization_id);

        // Qayta topshirish havolalari natija bilan birga o'chadi — topshirilgan yoki davom etayotgan test tarixi
        // (javoblar) yo'qolmasligi uchun bunday natija o'chirilmaydi. Kutilayotgan/muddati o'tgan havolalar o'chaveradi.
        $retakeSessions = $result->retakeSessions()->get();
        if ($retakeSessions->contains(fn ($s) => $s->status === 'in_progress' && $s->isActive())) {
            abort(422, 'Xodim hozir testni topshirmoqda');
        }
        if ($retakeSessions->contains('status', 'completed')) {
            abort(422, "Bu natija bo'yicha qayta topshirish testi topshirilgan. Test tarixi saqlanishi uchun uni o'chirib bo'lmaydi.");
        }

        $result->delete();

        return response()->json(['message' => 'Deleted']);
    }

    public function bulk(Request $request)
    {
        $request->validate([
            'results'                  => 'required|array',
            'results.*.periodic_exam_id' => 'required|exists:periodic_exams,id',
            'results.*.employee_id'    => 'required|exists:employees,id',
            'results.*.grade'          => 'required|in:excellent,good,satisfactory,unsatisfactory',
            'results.*.practical_grade' => 'nullable|in:excellent,good,satisfactory,unsatisfactory',
            'results.*.order_id'       => 'nullable|exists:orders,id',
            'results.*.score'          => 'nullable|numeric|min:0|max:100',
            'results.*.notes'          => 'nullable|string',
        ]);

        // Avval hammasi tekshiriladi — boshqa tashkilot yozuvi bo'lsa hech narsa saqlanmaydi.
        foreach ($request->results as $resultData) {
            $this->assertBelongsToExam($request->user(), (int) $resultData['periodic_exam_id'], (int) $resultData['employee_id'], $resultData['order_id'] ?? null);
        }

        $created = [];

        foreach ($request->results as $resultData) {
            $resultData = $this->setPassedStatus($resultData);
            $result = ExamResult::updateOrCreate(
                [
                    'periodic_exam_id' => $resultData['periodic_exam_id'],
                    'employee_id'      => $resultData['employee_id'],
                ],
                $resultData
            );
            $this->syncDocument($result, $resultData);
            $created[] = $result;
        }

        return response()->json($created, 201);
    }

    public function unsatisfactory(Request $request)
    {
        $user = $request->user();
        $query = ExamResult::with(['periodicExam.organization', 'employee', 'order'])
            ->where('grade', 'unsatisfactory')
            ->where('is_passed', false);

        OrgScope::applyVia($query, $user, 'periodicExam');

        return response()->json($query->get());
    }

    /**
     * Baho (nazariy yoki amaliy) kelgan bo'lsa natijaning guvohnomasini moslaydi; ogohlantirish bo'lsa qaytaradi.
     * Bog'lanishlarsiz nusxa beriladi: imtihon bazadan qayta o'qiladi va javobga ortiqcha bog'lanish qo'shilmaydi.
     */
    private function syncDocument(ExamResult $result, array $data): ?string
    {
        if (! array_key_exists('grade', $data) && ! array_key_exists('practical_grade', $data)) {
            return null;
        }

        return $this->certificates->syncForResult($result->withoutRelations());
    }

    private function setPassedStatus(array $data): array
    {
        return ExamResult::applyGradeStatus($data);
    }

    /**
     * Imtihon foydalanuvchi doirasida bo'lishi, xodim va buyruq esa imtihon tashkilotiga tegishli bo'lishi shart.
     */
    private function assertBelongsToExam($user, int $periodicExamId, int $employeeId, $orderId): void
    {
        $organizationId = (int) PeriodicExam::whereKey($periodicExamId)->value('organization_id');
        OrgScope::authorize($user, $organizationId);
        OrgScope::assertSameOrganization('employee_id', Employee::whereKey($employeeId)->value('organization_id'), $organizationId, 'Xodim imtihon tashkilotiga tegishli emas');
        if ($orderId) {
            OrgScope::assertSameOrganization('order_id', Order::whereKey($orderId)->value('organization_id'), $organizationId, 'Buyruq imtihon tashkilotiga tegishli emas');
        }
    }
}
