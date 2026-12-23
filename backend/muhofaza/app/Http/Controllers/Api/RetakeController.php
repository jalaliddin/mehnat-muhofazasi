<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\Order;
use App\Models\PeriodicExam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\OrgScope;

class RetakeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = ExamResult::with(['periodicExam.organization', 'employee', 'order', 'retakeSession'])
            ->where('retake_required', true)
            ->where('is_passed', false);

        OrgScope::applyVia($query, $user, 'periodicExam');

        $results = $query->get();
        $results->each(fn (ExamResult $r) => $r->retakeSession?->append('effective_status'));

        return response()->json($results);
    }

    /**
     * Qayta topshirish uchun onlayn test havolasi: faol havola bo'lsa — o'sha (200), aks holda yangisi (201).
     */
    public function createSession(Request $request, $resultId)
    {
        $result = ExamResult::with('periodicExam.examType')->findOrFail($resultId);
        OrgScope::authorize($request->user(), $result->periodicExam->organization_id);

        if (! $result->retake_required || $result->is_passed) {
            abort(422, "Bu natija bo'yicha qayta topshirish talab qilinmaydi");
        }

        $result->periodicExam->examType->ensureTestComposition();

        [$session, $created] = DB::transaction(function () use ($result) {
            // Natija qatori qulflanadi — ikki marta bosilganda ikkita faol havola yaratilmasin.
            ExamResult::whereKey($result->id)->lockForUpdate()->first();

            foreach ($result->retakeSessions()->whereIn('status', ['pending', 'in_progress'])->get() as $existing) {
                if ($existing->isActive()) {
                    return [$existing, false];
                }
                $existing->update(['status' => 'expired']);
            }

            return [ExamSession::create(ExamSession::newAttributes($result->periodicExam) + [
                'periodic_exam_id'    => $result->periodic_exam_id,
                'employee_id'         => $result->employee_id,
                'retake_of_result_id' => $result->id,
            ]), true];
        });

        return response()->json($session->fresh()->append('effective_status'), $created ? 201 : 200);
    }

    public function store(Request $request, $resultId)
    {
        $oldResult = ExamResult::with('periodicExam')->findOrFail($resultId);
        OrgScope::authorize($request->user(), $oldResult->periodicExam->organization_id);

        $data = $request->validate([
            'periodic_exam_id' => 'required|exists:periodic_exams,id',
            'grade'            => 'required|in:excellent,good,satisfactory,unsatisfactory',
            'order_id'         => 'nullable|exists:orders,id',
            'score'            => 'nullable|numeric|min:0|max:100',
            'notes'            => 'nullable|string',
        ]);

        // Qayta topshirish imtihoni ham shu tashkilotniki bo'lishi shart.
        OrgScope::assertSameOrganization('periodic_exam_id', PeriodicExam::whereKey($data['periodic_exam_id'])->value('organization_id'), (int) $oldResult->periodicExam->organization_id, 'Imtihon xodim tashkilotiga tegishli emas');
        if (! empty($data['order_id'])) {
            OrgScope::assertSameOrganization('order_id', Order::whereKey($data['order_id'])->value('organization_id'), (int) $oldResult->periodicExam->organization_id, 'Buyruq imtihon tashkilotiga tegishli emas');
        }

        // Eski oynadan ikkinchi natija yozilmasin.
        if (! $oldResult->retake_required || $oldResult->is_passed) {
            abort(422, "Bu natija bo'yicha qayta topshirish talab qilinmaydi");
        }

        $retakeSessions = $oldResult->retakeSessions()->whereIn('status', ['pending', 'in_progress'])->get();
        if ($retakeSessions->contains(fn ($s) => $s->status === 'in_progress' && $s->isActive())) {
            abort(422, 'Xodim hozir testni topshirmoqda');
        }

        $isPassed = $data['grade'] !== 'unsatisfactory';

        $newResult = ExamResult::create([
            'periodic_exam_id' => $data['periodic_exam_id'],
            'employee_id'      => $oldResult->employee_id,
            'order_id'         => $data['order_id'] ?? null,
            'grade'            => $data['grade'],
            'score'            => $data['score'] ?? null,
            'notes'            => $data['notes'] ?? null,
            'is_passed'        => $isPassed,
            'retake_required'  => !$isPassed,
            'practical_grade'  => $oldResult->practicalGradeFor((int) $data['periodic_exam_id']),
        ]);

        // Mark old result as retake assigned
        $oldResult->update([
            'retake_required' => false,
            'retake_exam_id'  => $data['periodic_exam_id'],
        ]);

        // Qo'lda baho qo'yildi — hali boshlanmagan test havolasi endi kerak emas.
        $retakeSessions->where('status', 'pending')->each->delete();

        return response()->json($newResult->load(['periodicExam', 'employee']), 201);
    }
}
