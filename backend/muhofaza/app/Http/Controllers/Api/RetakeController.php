<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamResult;
use App\Models\Order;
use App\Models\PeriodicExam;
use Illuminate\Http\Request;
use App\Support\OrgScope;

class RetakeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = ExamResult::with(['periodicExam.organization', 'employee', 'order'])
            ->where('retake_required', true)
            ->where('is_passed', false);

        OrgScope::applyVia($query, $user, 'periodicExam');

        return response()->json($query->get());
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
        ]);

        // Mark old result as retake assigned
        $oldResult->update([
            'retake_required' => false,
            'retake_exam_id'  => $data['periodic_exam_id'],
        ]);

        return response()->json($newResult->load(['periodicExam', 'employee']), 201);
    }
}
