<?php

namespace Tests\Feature\Proctoring;

use App\Models\ExamSession;
use App\Models\ExamType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ProctoringSettingTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private function typePayload(array $extra = []): array
    {
        return array_merge(['name' => 'Tur', 'frequency_months' => 12], $extra);
    }

    public function test_exam_type_defaults_to_none(): void
    {
        $org = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('admin'));

        $id = $this->postJson('/api/exam-types', $this->typePayload(['organization_id' => $org->id]))
            ->assertCreated()->json('id');

        $this->assertSame('none', ExamType::find($id)->proctoring);
    }

    public function test_exam_type_saves_level(): void
    {
        $org = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('admin'));

        $id = $this->postJson('/api/exam-types', $this->typePayload(['organization_id' => $org->id, 'proctoring' => 'screen_camera']))
            ->assertCreated()->json('id');
        $this->assertSame('screen_camera', ExamType::find($id)->proctoring);

        $this->putJson("/api/exam-types/{$id}", ['proctoring' => 'screen'])->assertOk();
        $this->assertSame('screen', ExamType::find($id)->proctoring);

        $row = collect($this->getJson('/api/exam-types')->assertOk()->json())->firstWhere('id', $id);
        $this->assertSame('screen', $row['proctoring']);
    }

    public function test_exam_type_rejects_unknown_level(): void
    {
        $org = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/exam-types', $this->typePayload(['organization_id' => $org->id, 'proctoring' => 'camera']))
            ->assertStatus(422)->assertJsonValidationErrors('proctoring');
    }

    public function test_effective_level_prefers_session_value(): void
    {
        $exam = $this->makeExam(null, [], ['proctoring' => 'screen_camera']);
        $session = $this->makeSession($exam, $this->makeEmployee($exam));

        $this->assertSame('screen_camera', $session->effectiveProctoring());
        $this->assertSame('screen_camera', $session->effective_proctoring);

        $session->update(['proctoring' => 'screen']);
        $this->assertSame('screen', $session->fresh()->effectiveProctoring());
    }

    public function test_remaining_seconds_and_is_running(): void
    {
        $exam = $this->makeExam();
        $session = $this->makeSession($exam, $this->makeEmployee($exam));

        $this->assertSame(0, $session->remainingSeconds());
        $this->assertFalse($session->isRunning());

        $session->update(['status' => 'in_progress', 'started_at' => now()->subMinutes(10), 'duration_minutes' => 30]);
        $this->assertSame(1200, $session->remainingSeconds());
        $this->assertTrue($session->isRunning());

        $session->update(['duration_minutes' => 31]);
        $this->assertSame(1260, $session->remainingSeconds());

        $session->update(['started_at' => now()->subMinutes(31), 'duration_minutes' => 30]);
        $this->assertSame(0, $session->remainingSeconds());
        $this->assertFalse($session->isRunning());
    }

    public function test_log_event_stores_event(): void
    {
        $exam = $this->makeExam();
        $session = $this->makeSession($exam, $this->makeEmployee($exam));

        $event = $session->logEvent('resumed', ['a' => 1]);

        $this->assertSame(['a' => 1], $event->fresh()->meta);
        $this->assertCount(1, $session->events);
    }
}
