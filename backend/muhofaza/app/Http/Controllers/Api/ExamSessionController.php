<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamSession;
use App\Models\PeriodicExam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Employee;
use App\Support\OrgScope;
use App\Support\Proctoring;

class ExamSessionController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['periodic_exam_id' => 'required|exists:periodic_exams,id']);

        $user = $request->user();
        $exam = PeriodicExam::findOrFail($request->periodic_exam_id);

        OrgScope::authorize($user, $exam->organization_id);

        return response()->json(
            ExamSession::with('employee', 'periodicExam.examType')
                ->where('periodic_exam_id', $request->periodic_exam_id)
                ->get()
                ->append('effective_proctoring')
        );
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'periodic_exam_id' => 'required|exists:periodic_exams,id',
            'employee_ids'     => 'nullable|array',
            'employee_ids.*'   => 'integer|exists:employees,id',
        ]);

        $user = $request->user();
        $exam = PeriodicExam::with('examType')->findOrFail($data['periodic_exam_id']);

        OrgScope::authorize($user, $exam->organization_id);

        // Havola faqat imtihon tashkilotining xodimlariga yaratiladi.
        if (! empty($data['employee_ids'])) {
            $foreign = Employee::whereIn('id', $data['employee_ids'])
                ->where('organization_id', '!=', $exam->organization_id)
                ->exists();
            if ($foreign) {
                throw ValidationException::withMessages(['employee_ids' => ['Xodim imtihon tashkilotiga tegishli emas']]);
            }
        }

        // Havolalar faqat shu davriy imtihonga qo'shilgan (bo'limlar bo'yicha tanlangan) faol xodimlarga yaratiladi.
        $employeeIds = $data['employee_ids'] ?? $exam->employees()
            ->where('employees.is_active', true)
            ->pluck('employees.id')
            ->all();

        if (empty($employeeIds)) {
            abort(422, "Avval imtihonga xodimlarni qo'shing (bo'limlarni tanlang)");
        }

        $exam->examType->ensureTestComposition();

        // Imtihonga kirmagan xodimlarning hali boshlanmagan eski havolalari o'chiriladi
        // (boshlangan va tugagan testlarga, qayta topshirish havolalariga tegilmaydi).
        if (! isset($data['employee_ids'])) {
            ExamSession::where('periodic_exam_id', $exam->id)
                ->whereNull('retake_of_result_id')
                ->where('status', 'pending')
                ->whereNotIn('employee_id', $employeeIds)
                ->delete();
        }

        $sessions = [];

        foreach ($employeeIds as $employeeId) {
            // Faqat asosiy havola (qayta topshirish havolalari Qayta topshirish sahifasidan beriladi).
            $session = ExamSession::firstOrCreate(
                [
                    'periodic_exam_id'    => $exam->id,
                    'employee_id'         => $employeeId,
                    'retake_of_result_id' => null,
                ],
                ExamSession::newAttributes($exam)
            );

            $sessions[] = $session;
        }

        return response()->json(
            ExamSession::with('employee')->whereIn('id', collect($sessions)->pluck('id'))->get()
        );
    }

    public function destroy(Request $request, $id)
    {
        $session = ExamSession::with('periodicExam')->findOrFail($id);
        OrgScope::authorize($request->user(), $session->periodicExam->organization_id);

        if ($session->status !== 'pending') {
            abort(422, 'Faqat boshlanmagan sessiyani o\'chirish mumkin');
        }

        $session->delete();

        return response()->json(['message' => 'Deleted']);
    }

    public function lowerProctoring(Request $request, $id)
    {
        $session = ExamSession::with('periodicExam.examType')->findOrFail($id);
        OrgScope::authorize($request->user(), $session->periodicExam->organization_id);

        $data = $request->validate(['level' => 'required|in:none,screen,screen_camera']);

        if ($session->status !== 'pending' && ! $session->isRunning()) {
            abort(422, "Faqat boshlanmagan yoki davom etayotgan testda o'zgartiriladi");
        }

        $from = $session->effectiveProctoring();
        if (Proctoring::rank($data['level']) >= Proctoring::rank($from)) {
            abort(422, 'Nazoratni faqat pasaytirish mumkin');
        }

        DB::transaction(function () use ($session, $data, $from, $request) {
            $session->update(['proctoring' => $data['level']]);
            $session->logEvent('proctoring_lowered', [
                'from'      => $from,
                'to'        => $data['level'],
                'user_id'   => $request->user()->id,
                'user_name' => $request->user()->name,
            ]);
        });

        return response()->json(['id' => $session->id, 'proctoring' => $session->proctoring]);
    }
}
