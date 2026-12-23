<?php

namespace Tests\Feature\Retakes;

use App\Models\Certificate;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\Organization;
use App\Models\PeriodicExam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class RetakeSubmissionTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private PeriodicExam $exam;

    private ExamResult $failed;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->exam = $this->makeExam();
        $this->failed = $this->makeResult($this->exam, 'unsatisfactory');
        Sanctum::actingAs($this->makeUser('operator', Organization::find($this->exam->organization_id)));
    }

    private function createLink(): ExamSession
    {
        return ExamSession::find($this->postJson("/api/retakes/{$this->failed->id}/session")->assertSuccessful()->json('id'));
    }

    private function start(ExamSession $session): TestResponse
    {
        return $this->postJson("/api/public/exam-sessions/{$session->token}/start");
    }

    private function takeTest(ExamSession $session, bool $allCorrect): TestResponse
    {
        $answers = collect($this->start($session)->assertOk()->json('questions'))->map(fn ($q) => [
            'exam_session_question_id' => $q['exam_session_question_id'],
            'selected_option'          => $allCorrect ? 'A' : 'B',
        ])->all();

        return $this->postJson("/api/public/exam-sessions/{$session->token}/submit", ['answers' => $answers])->assertOk();
    }

    private function manualGrade(): TestResponse
    {
        return $this->postJson("/api/retakes/{$this->failed->id}", [
            'periodic_exam_id' => $this->exam->id,
            'grade'            => 'satisfactory',
        ]);
    }

    private function newResult(): ExamResult
    {
        return ExamResult::whereKeyNot($this->failed->id)->sole();
    }

    public function test_passing_retake_closes_old_result_and_issues_certificate(): void
    {
        $this->takeTest($this->createLink(), true);

        $new = $this->newResult();
        $this->assertTrue($new->is_passed);
        $this->assertSame('Qayta topshirish — onlayn test', $new->notes);

        $old = $this->failed->fresh();
        $this->assertFalse($old->retake_required);
        $this->assertSame($this->exam->id, $old->retake_exam_id);

        $this->assertSame([], $this->getJson('/api/retakes')->assertOk()->json());
        $this->assertSame(1, Certificate::count());
    }

    public function test_failing_retake_puts_new_result_in_list(): void
    {
        $this->takeTest($this->createLink(), false);

        $list = $this->getJson('/api/retakes')->assertOk()->json();
        $this->assertCount(1, $list);
        $this->assertSame($this->newResult()->id, $list[0]['id']);
        $this->assertFalse($this->failed->fresh()->retake_required);
    }

    public function test_start_rejected_when_old_result_closed(): void
    {
        $session = $this->createLink();
        $this->failed->update(['retake_required' => false]);

        $this->start($session)->assertStatus(422)->assertJsonPath('message', 'Bu havola endi amal qilmaydi');
        $this->assertSame('pending', $session->fresh()->status);
    }

    public function test_old_expired_link_cannot_start_after_new_link(): void
    {
        $old = $this->createLink();
        $old->update(['status' => 'in_progress', 'started_at' => now()->subMinutes(31)]);
        $this->createLink();

        $this->start($old)->assertStatus(422);
    }

    public function test_manual_grade_deletes_pending_retake_link(): void
    {
        $session = $this->createLink();

        $this->manualGrade()->assertCreated();

        $this->assertNull(ExamSession::find($session->id));
    }

    public function test_manual_grade_rejected_while_retake_in_progress(): void
    {
        $this->start($this->createLink())->assertOk();

        $this->manualGrade()->assertStatus(422)->assertJsonPath('message', 'Xodim hozir testni topshirmoqda');
        $this->assertSame(1, ExamResult::count());
    }

    public function test_manual_grade_rejected_for_closed_result(): void
    {
        $this->failed->update(['retake_required' => false]);

        $this->manualGrade()->assertStatus(422)
            ->assertJsonPath('message', "Bu natija bo'yicha qayta topshirish talab qilinmaydi");
        $this->assertSame(1, ExamResult::count());
    }

    public function test_monitoring_marks_retake_sessions(): void
    {
        $primary = $this->makeSession($this->exam, $this->makeEmployee($this->exam, 'Birinchi urinish'));
        $this->start($primary)->assertOk();
        $retake = $this->createLink();
        $questions = $this->start($retake)->assertOk()->json('questions');

        $active = collect($this->getJson('/api/monitoring/active')->assertOk()->json())->keyBy('id');
        $this->assertTrue($active[$retake->id]['is_retake']);
        $this->assertFalse($active[$primary->id]['is_retake']);

        $this->postJson("/api/public/exam-sessions/{$retake->token}/submit", ['answers' => array_map(fn ($q) => [
            'exam_session_question_id' => $q['exam_session_question_id'],
            'selected_option'          => 'A',
        ], $questions)])->assertOk();
        $finished = collect($this->getJson('/api/monitoring/finished')->assertOk()->json('data'))->keyBy('id');
        $this->assertTrue($finished[$retake->id]['is_retake']);
    }

    public function test_deleting_failed_result_blocked_when_retake_test_completed(): void
    {
        $session = $this->createLink();
        $this->takeTest($session, true);

        $this->deleteJson("/api/exam-results/{$this->failed->id}")->assertStatus(422)
            ->assertJsonPath('message', "Bu natija bo'yicha qayta topshirish testi topshirilgan. Test tarixi saqlanishi uchun uni o'chirib bo'lmaydi.");

        $this->assertNotNull($this->failed->fresh());
        $this->assertNotNull(ExamSession::find($session->id));
    }

    public function test_deleting_failed_result_blocked_while_retake_in_progress(): void
    {
        $session = $this->createLink();
        $this->start($session)->assertOk();

        $this->deleteJson("/api/exam-results/{$this->failed->id}")->assertStatus(422)
            ->assertJsonPath('message', 'Xodim hozir testni topshirmoqda');

        $this->assertNotNull(ExamSession::find($session->id));
    }

    public function test_deleting_failed_result_removes_its_pending_link(): void
    {
        $session = $this->createLink();

        $this->deleteJson("/api/exam-results/{$this->failed->id}")->assertOk();

        $this->assertNull($this->failed->fresh());
        $this->assertNull(ExamSession::find($session->id));
    }
}
