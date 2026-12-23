<?php

namespace Tests\Feature\Proctoring;

use App\Models\ExamSession;
use App\Models\ExamSessionEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ProctoringEventsTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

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

    private function runningSession(string $level = 'screen_camera', array $headers = []): ExamSession
    {
        $exam = $this->makeExam(null, [], ['proctoring' => 'screen']);
        $session = $this->makeSession($exam, $this->makeEmployee($exam));
        $this->postJson("/api/public/exam-sessions/{$session->token}/start", [], $headers)->assertOk();
        $session->update(['proctoring' => $level]);

        return $session->fresh();
    }

    private function url(ExamSession $s): string
    {
        return "/api/public/exam-sessions/{$s->token}/events";
    }

    public function test_events_saved_with_server_time_minus_age(): void
    {
        $session = $this->runningSession('screen');

        $this->postJson($this->url($session), ['events' => [
            ['type' => 'tab_hidden', 'age_ms' => 5000, 'meta' => ['duration_ms' => 3000]],
        ]])->assertOk()->assertJson(['saved' => 1, 'proctoring' => 'screen']);

        $event = $session->events()->where('type', 'tab_hidden')->firstOrFail();
        $this->assertSame('2026-12-23 09:59:55', $event->occurred_at->format('Y-m-d H:i:s'));
        $this->assertSame(3000, $event->meta['duration_ms']);
    }

    public function test_age_is_clamped_to_ten_minutes(): void
    {
        $session = $this->runningSession();

        $this->postJson($this->url($session), ['events' => [['type' => 'window_blur', 'age_ms' => 3600000]]])->assertOk();
        $this->assertSame('2026-12-23 09:50:00', $session->events()->first()->occurred_at->format('Y-m-d H:i:s'));

        $this->postJson($this->url($session), ['events' => [['type' => 'window_blur', 'age_ms' => -5]]])->assertStatus(422);
    }

    public function test_server_only_types_rejected(): void
    {
        $session = $this->runningSession();

        $this->postJson($this->url($session), ['events' => [['type' => 'device_changed', 'age_ms' => 0]]])->assertStatus(422);
    }

    public function test_more_than_50_events_rejected(): void
    {
        $session = $this->runningSession();
        $events = array_fill(0, 51, ['type' => 'window_blur', 'age_ms' => 0]);

        $this->postJson($this->url($session), ['events' => $events])->assertStatus(422);
    }

    public function test_meta_over_1kb_rejected(): void
    {
        $session = $this->runningSession();

        $this->postJson($this->url($session), ['events' => [
            ['type' => 'window_blur', 'age_ms' => 0, 'meta' => ['x' => str_repeat('a', 1100)]],
        ]])->assertStatus(422);
        $this->assertSame(0, $session->events()->count());
    }

    public function test_events_rejected_when_not_running_or_none(): void
    {
        $exam = $this->makeExam(null, [], ['proctoring' => 'screen']);
        $pending = $this->makeSession($exam, $this->makeEmployee($exam));
        $pending->update(['proctoring' => 'screen']);
        $payload = ['events' => [['type' => 'window_blur', 'age_ms' => 0]]];

        $this->postJson($this->url($pending), $payload)
            ->assertStatus(422)->assertJsonPath('message', 'Test boshlanmagan yoki yakunlangan');

        $none = $this->runningSession('none');
        $this->postJson($this->url($none), $payload)
            ->assertStatus(422)->assertJsonPath('message', 'Bu testda nazorat yoqilmagan');
    }

    private function sendBlur(ExamSession $s)
    {
        return $this->postJson($this->url($s), ['events' => [['type' => 'window_blur', 'age_ms' => 0]]]);
    }

    public function test_events_accepted_within_grace_after_deadline(): void
    {
        $session = $this->runningSession();
        $deadline = now()->addMinutes($session->duration_minutes);

        Carbon::setTestNow($deadline->copy()->addSecond());
        $this->sendBlur($session)->assertOk()->assertJson(['saved' => 1]);

        $session->update(['status' => 'expired']);
        Carbon::setTestNow($deadline->copy()->addSeconds(120));
        $this->sendBlur($session)->assertOk();
    }

    public function test_events_accepted_within_grace_after_submit(): void
    {
        $session = $this->runningSession();
        $session->update(['status' => 'completed', 'finished_at' => now()]);

        Carbon::setTestNow(now()->addSeconds(120));
        $this->sendBlur($session)->assertOk()->assertJson(['saved' => 1]);
    }

    public function test_events_rejected_after_grace_window(): void
    {
        $session = $this->runningSession();
        $start = now();
        $deadline = $start->copy()->addMinutes($session->duration_minutes);

        Carbon::setTestNow($deadline->copy()->addSeconds(121));
        foreach (['in_progress', 'expired'] as $status) {
            $session->update(['status' => $status]);
            $this->sendBlur($session)
                ->assertStatus(422)->assertJsonPath('message', 'Test boshlanmagan yoki yakunlangan');
        }

        // Topshirilgan testda oyna finished_at dan sanaladi, muddat tugamagan bo'lsa ham.
        $session->update(['status' => 'completed', 'finished_at' => $start]);
        Carbon::setTestNow($start->copy()->addSeconds(121));
        $this->sendBlur($session)
            ->assertStatus(422)->assertJsonPath('message', 'Test boshlanmagan yoki yakunlangan');

        $this->assertSame(0, $session->events()->count());
    }

    public function test_events_rejected_in_grace_window_at_none(): void
    {
        $session = $this->runningSession('none');
        $session->update(['status' => 'completed', 'finished_at' => now()]);

        $this->sendBlur($session)
            ->assertStatus(422)->assertJsonPath('message', 'Bu testda nazorat yoqilmagan');
    }

    public function test_resume_survives_logging_failure(): void
    {
        $session = $this->runningSession();
        ExamSessionEvent::creating(fn () => throw new \RuntimeException('log failed'));
        Exceptions::fake();

        $this->getJson("/api/public/exam-sessions/{$session->token}/questions")
            ->assertOk()->assertJsonStructure(['questions']);

        Exceptions::assertReported(\RuntimeException::class);
    }

    public function test_response_reports_current_level(): void
    {
        $session = $this->runningSession('screen_camera');
        $session->update(['proctoring' => 'screen']);

        $this->postJson($this->url($session), ['events' => [['type' => 'window_blur', 'age_ms' => 0]]])
            ->assertOk()->assertJsonPath('proctoring', 'screen');
    }

    public function test_resume_from_other_device_and_ip_logs_events(): void
    {
        $session = $this->runningSession('screen_camera', ['X-Device-Id' => 'dev-1']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
            ->getJson("/api/public/exam-sessions/{$session->token}/questions", ['X-Device-Id' => 'dev-2'])
            ->assertOk();

        $types = $session->events()->pluck('type')->all();
        $this->assertContains('resumed', $types);
        $this->assertContains('device_changed', $types);
        $this->assertContains('ip_changed', $types);
        $this->assertSame('10.0.0.9', $session->events()->where('type', 'ip_changed')->first()->meta['ip']);
    }

    public function test_resume_same_device_logs_only_resumed(): void
    {
        $session = $this->runningSession('screen_camera', ['X-Device-Id' => 'dev-1']);

        $this->getJson("/api/public/exam-sessions/{$session->token}/questions", ['X-Device-Id' => 'dev-1'])->assertOk();

        $this->assertSame(['resumed'], $session->events()->pluck('type')->all());
    }

    public function test_resume_without_proctoring_logs_nothing(): void
    {
        $session = $this->runningSession('none');

        $this->getJson("/api/public/exam-sessions/{$session->token}/questions", ['X-Device-Id' => 'dev-2'])->assertOk();

        $this->assertSame(0, $session->events()->count());
    }
}
