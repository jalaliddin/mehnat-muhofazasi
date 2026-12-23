<?php

namespace Tests\Feature\Proctoring;

use App\Models\ExamSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ProctoringStartTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function newSession(string $level): ExamSession
    {
        $exam = $this->makeExam(null, [], ['proctoring' => $level]);

        return $this->makeSession($exam, $this->makeEmployee($exam));
    }

    public function test_start_requires_selfie_for_camera_level(): void
    {
        $session = $this->newSession('screen_camera');

        $this->postJson("/api/public/exam-sessions/{$session->token}/start")
            ->assertStatus(422)->assertJsonPath('message', 'Avval kamera orqali suratga tushing');
        $this->assertSame(0, $session->sessionQuestions()->count());
        $this->assertSame('pending', $session->fresh()->status);

        $this->post("/api/public/exam-sessions/{$session->token}/snapshots", [
            'kind' => 'selfie', 'trigger' => 'selfie', 'image' => UploadedFile::fake()->image('s.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->postJson("/api/public/exam-sessions/{$session->token}/start")->assertOk();
    }

    public function test_start_copies_level_and_records_client(): void
    {
        $session = $this->newSession('screen');

        $this->postJson("/api/public/exam-sessions/{$session->token}/start", [], [
            'X-Device-Id' => 'dev-1', 'User-Agent' => 'UA-test',
        ])->assertOk();

        $session->refresh();
        $this->assertSame('screen', $session->proctoring);
        $this->assertSame('dev-1', $session->device_id);
        $this->assertSame('UA-test', $session->start_user_agent);
        $this->assertSame('127.0.0.1', $session->start_ip);
    }

    public function test_start_keeps_level_lowered_before_start(): void
    {
        $session = $this->newSession('screen_camera');
        $session->update(['proctoring' => 'screen']);

        $this->postJson("/api/public/exam-sessions/{$session->token}/start")->assertOk();

        $this->assertSame('screen', $session->fresh()->proctoring);
    }

    public function test_type_change_does_not_affect_started_session(): void
    {
        $session = $this->newSession('screen');
        $this->postJson("/api/public/exam-sessions/{$session->token}/start")->assertOk();

        $session->periodicExam->examType->update(['proctoring' => 'none']);

        $this->getJson("/api/public/exam-sessions/{$session->token}")->assertJsonPath('proctoring', 'screen');
    }

    public function test_show_returns_proctoring_fields(): void
    {
        $session = $this->newSession('screen_camera');

        $this->getJson("/api/public/exam-sessions/{$session->token}")
            ->assertOk()
            ->assertJsonPath('proctoring', 'screen_camera')
            ->assertJsonPath('employee_position', 'Muhandis')
            ->assertJsonPath('client_organization_name', null)
            ->assertJsonPath('has_selfie', false)
            ->assertJsonPath('retention_days', 90);
    }
}
