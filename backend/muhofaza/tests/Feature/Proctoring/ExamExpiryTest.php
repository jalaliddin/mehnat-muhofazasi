<?php

namespace Tests\Feature\Proctoring;

use App\Models\ExamSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ExamExpiryTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private array $answers;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-23 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Boshlangan test; soat muddatdan $seconds soniya keyinga suriladi. */
    private function sessionPastDeadline(int $seconds): ExamSession
    {
        $exam = $this->makeExam();
        $session = $this->makeSession($exam, $this->makeEmployee($exam));
        $questions = $this->postJson("/api/public/exam-sessions/{$session->token}/start")->assertOk()->json('questions');
        $this->answers = array_map(fn ($q) => [
            'exam_session_question_id' => $q['exam_session_question_id'],
            'selected_option'          => $q['options'][0]['key'],
        ], $questions);

        Carbon::setTestNow(now()->addMinutes($session->duration_minutes)->addSeconds($seconds));

        return $session;
    }

    private function url(ExamSession $s, string $path = ''): string
    {
        return "/api/public/exam-sessions/{$s->token}{$path}";
    }

    public function test_show_within_grace_keeps_session_in_progress(): void
    {
        $session = $this->sessionPastDeadline(30);

        $this->getJson($this->url($session))->assertOk()->assertJsonPath('status', 'in_progress');
        $this->assertSame('in_progress', $session->fresh()->status);
    }

    public function test_submit_after_show_within_grace_is_graded(): void
    {
        $session = $this->sessionPastDeadline(30);
        $this->getJson($this->url($session))->assertOk();

        $this->postJson($this->url($session, '/submit'), ['answers' => $this->answers])->assertOk();

        $session->refresh();
        $this->assertSame('completed', $session->status);
        $this->assertNotNull($session->exam_result_id);
    }

    public function test_show_after_grace_expires_and_submit_is_rejected(): void
    {
        $session = $this->sessionPastDeadline(121);

        $this->getJson($this->url($session))->assertOk()->assertJsonPath('status', 'expired');
        $this->postJson($this->url($session, '/submit'), ['answers' => $this->answers])->assertStatus(422);
        $this->assertNull($session->fresh()->exam_result_id);
    }

    public function test_reload_within_grace_returns_zero_remaining_time(): void
    {
        $session = $this->sessionPastDeadline(30);

        $this->getJson($this->url($session, '/questions'))->assertOk()->assertJsonPath('remaining_seconds', 0);
    }
}
