<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamSession;
use App\Models\PeriodicExam;
use App\Models\User;
use App\Support\Proctoring;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Builder;
use App\Support\OrgScope;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Testlarni real vaqtda kuzatish (faqat o'qish). Admin — hammasi; tashkiloti biriktirilgan
 * operator va auditor — faqat o'sha tashkilot; tashkilotsiz auditor — hammasi.
 */
class MonitoringController extends Controller
{
    public function active(Request $request)
    {
        $sessions = $this->scopedSessions($request->user())
            ->where('status', 'in_progress')
            ->whereNotNull('started_at')
            ->with(['employee:id,full_name', 'periodicExam:id,title,organization_id', 'periodicExam.organization:id,name', 'periodicExam.examType'])
            ->withCount([
                'sessionQuestions as total',
                'sessionQuestions as answered' => fn ($q) => $q->whereNotNull('selected_option'),
                'events as violations' => fn ($q) => $q->whereIn('type', Proctoring::VIOLATION_TYPES),
            ])
            ->withMax('sessionQuestions as last_activity_at', 'answered_at')
            ->withMax(['snapshots as last_screen_at' => fn ($q) => $q->where('kind', 'screen')], 'taken_at')
            ->orderByDesc('started_at')
            ->get()
            // Brauzer yopilib, vaqti o'tib ketgan (lekin holati hali in_progress) testlar ko'rsatilmaydi.
            ->filter(fn (ExamSession $s) => $s->remainingSeconds() > 0)
            ->map(fn (ExamSession $s) => [
                'id'                => $s->id,
                'employee'          => $this->employee($s),
                'organization'      => $this->organization($s),
                'periodic_exam'     => ['id' => $s->periodicExam->id, 'title' => $s->periodicExam->title],
                'is_retake'         => $s->retake_of_result_id !== null,
                'started_at'        => $s->started_at,
                'remaining_seconds' => $s->remainingSeconds(),
                'answered'          => (int) $s->answered,
                'total'             => (int) $s->total,
                'last_activity_at'  => $this->isoUtc($s->last_activity_at),
                'proctoring'        => $s->effectiveProctoring(),
                'violations'        => (int) $s->violations,
                'screen_stale'      => $this->screenStale($s),
            ])
            ->values();

        return response()->json($sessions);
    }

    public function finished(Request $request)
    {
        $query = $this->scopedSessions($request->user())
            ->where('status', 'completed')
            ->with(['employee:id,full_name', 'periodicExam:id,title,organization_id', 'periodicExam.organization:id,name', 'periodicExam.examType', 'examResult:id,grade'])
            ->withCount(['events as violations' => fn ($q) => $q->whereIn('type', Proctoring::VIOLATION_TYPES)]);

        if ($request->filled('periodic_exam_id')) {
            $query->where('periodic_exam_id', $request->periodic_exam_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('finished_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('finished_at', '<=', $request->date_to);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('employee', fn ($q) => $q->where('full_name', 'like', "%{$search}%"));
        }

        $perPage = min(max((int) $request->input('per_page', 25), 1), 100);

        return response()->json(
            $query->orderByDesc('finished_at')->paginate($perPage)->through(fn (ExamSession $s) => [
                'id'            => $s->id,
                'employee'      => $this->employee($s),
                'organization'  => $this->organization($s),
                'periodic_exam' => ['id' => $s->periodicExam->id, 'title' => $s->periodicExam->title],
                'is_retake'     => $s->retake_of_result_id !== null,
                'finished_at'   => $s->finished_at,
                'score_percent' => $s->score_percent === null ? null : (float) $s->score_percent,
                'grade'         => $s->examResult?->grade,
                'proctoring'    => $s->effectiveProctoring(),
                'violations'    => (int) $s->violations,
            ])
        );
    }

    public function show(Request $request, $id)
    {
        $session = ExamSession::with(['employee', 'periodicExam.organization', 'periodicExam.examType', 'examResult', 'sessionQuestions.question', 'events', 'snapshots'])->findOrFail($id);
        $this->authorizeSession($request->user(), $session);

        // Faqat topshirilgan testda saqlangan baho bor; qolganlarida (davom etayotgan, vaqti tugagan) jonli hisoblanadi.
        $live = $session->status !== 'completed';

        $questions = $session->sessionQuestions->map(function ($sq) use ($live) {
            $selected = $sq->selected_option;
            $correctOption = $sq->question->correct_option;

            return [
                'order'           => $sq->question_order,
                'question_text'   => $sq->question->question_text,
                'options'         => $sq->shuffled_options,
                'selected_option' => $selected,
                'correct_option'  => $correctOption,
                // Davom etayotgan testda jonli hisoblanadi, tugaganida saqlangan baho olinadi.
                'is_correct'      => $selected === null ? null : ($live ? $selected === $correctOption : (bool) $sq->is_correct),
                'answered_at'     => $sq->answered_at,
                'points'          => $sq->question->points,
            ];
        });

        $correct = $questions->where('is_correct', true);
        $scorePercent = $live
            ? round($correct->sum('points') / max($session->total_points, 1) * 100, 2)
            : ($session->score_percent === null ? null : (float) $session->score_percent);

        return response()->json([
            'id'                => $session->id,
            'status'            => $session->status,
            'employee'          => $this->employee($session),
            'organization'      => $this->organization($session),
            'periodic_exam'     => ['id' => $session->periodicExam->id, 'title' => $session->periodicExam->title],
            'started_at'        => $session->started_at,
            'finished_at'       => $session->finished_at,
            'remaining_seconds' => $session->status === 'in_progress' ? $session->remainingSeconds() : null,
            'summary'           => [
                'answered'      => $questions->whereNotNull('selected_option')->count(),
                'total'         => $questions->count(),
                'correct'       => $correct->count(),
                'score_percent' => $scorePercent,
            ],
            'grade'             => $session->examResult?->grade,
            'questions'         => $questions->map(fn ($q) => collect($q)->except('points'))->values(),
            'proctoring'        => $session->effectiveProctoring(),
            'start_ip'          => $session->start_ip,
            'start_user_agent'  => $session->start_user_agent,
            'events'            => $session->events->map(fn ($e) => [
                'type' => $e->type, 'occurred_at' => $e->occurred_at, 'meta' => $e->meta,
            ])->values(),
            'snapshots'         => $session->snapshots->sortBy('taken_at')->map(fn ($n) => [
                'id' => $n->id, 'kind' => $n->kind, 'trigger' => $n->trigger, 'taken_at' => $n->taken_at,
            ])->values(),
            'has_employee_photo' => $this->employeePhotoPath($session) !== null,
        ]);
    }

    public function snapshot(Request $request, $id, $snapshotId)
    {
        $session = ExamSession::with('periodicExam')->findOrFail($id);
        $this->authorizeSession($request->user(), $session);

        $snapshot = $session->snapshots()->findOrFail($snapshotId);
        abort_unless(Storage::disk('local')->exists($snapshot->path), 404, 'Rasm yo\'q');

        return Storage::disk('local')->response($snapshot->path, null, [
            'Content-Type'  => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function employeePhoto(Request $request, $id)
    {
        $session = ExamSession::with(['periodicExam', 'employee'])->findOrFail($id);
        $this->authorizeSession($request->user(), $session);

        $path = $this->employeePhotoPath($session);
        abort_if($path === null, 404, 'Rasm yo\'q');

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store']);
    }

    public function exams(Request $request)
    {
        $query = PeriodicExam::query()->select(['id', 'title'])->orderByDesc('exam_date')->orderByDesc('id');

        OrgScope::apply($query, $request->user());

        return response()->json($query->get()->map(fn ($e) => ['id' => $e->id, 'title' => $e->title]));
    }

    /** Xodim rasmi yo'li (photo_path ustuni bo'lmagan tarmoqda null) — faqat fayl mavjud bo'lsa. */
    private function employeePhotoPath(ExamSession $session): ?string
    {
        $path = $session->employee?->getAttribute('photo_path');

        return $path && Storage::disk('local')->exists($path) ? $path : null;
    }

    /** Nazorat yoqilgan, lekin oxirgi ekran surati (yoki boshlanish) 3 daqiqadan eski. */
    private function screenStale(ExamSession $s): bool
    {
        if ($s->effectiveProctoring() === 'none') {
            return false;
        }

        $last = $s->last_screen_at !== null
            ? Carbon::parse($s->last_screen_at, config('app.timezone'))
            : $s->started_at;

        return $last->lt(now()->subMinutes(3));
    }

    private function scopedSessions(User $user): Builder
    {
        $query = ExamSession::query();

        return OrgScope::applyVia($query, $user, 'periodicExam');
    }

    private function authorizeSession(User $user, ExamSession $session): void
    {
        OrgScope::authorize($user, $session->periodicExam->organization_id);
    }


    /**
     * Agregat (withMax) qiymati xom DB satri bo'lib keladi — vaqt mintaqasisiz. Uni boshqa sanalar kabi
     * UTC ISO 8601 ("…Z") ga keltiramiz, aks holda brauzer uni mahalliy vaqt deb o'qiydi.
     */
    private function isoUtc(?string $value): ?string
    {
        return $value === null ? null : Carbon::parse($value, config('app.timezone'))->utc()->toJSON();
    }

    private function employee(ExamSession $session): array
    {
        return ['id' => $session->employee->id, 'full_name' => $session->employee->full_name];
    }

    private function organization(ExamSession $session): ?array
    {
        $org = $session->periodicExam->organization;

        return $org ? ['id' => $org->id, 'name' => $org->name] : null;
    }
}
