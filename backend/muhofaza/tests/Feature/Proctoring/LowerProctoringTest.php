<?php

namespace Tests\Feature\Proctoring;

use App\Models\ExamSession;
use App\Models\ExamSessionEvent;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class LowerProctoringTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private Organization $org;

    private User $operator;

    private function newSession(string $level, array $attrs = []): ExamSession
    {
        $this->org = $this->makeOrganization();
        $this->operator = $this->makeUser('operator', $this->org);
        $exam = $this->makeExam($this->org, [], ['proctoring' => $level]);
        $session = $this->makeSession($exam, $this->makeEmployee($exam));
        $session->update(['proctoring' => $level] + $attrs);

        return $session;
    }

    private function lower(ExamSession $session, string $level)
    {
        return $this->postJson("/api/exam-sessions/{$session->id}/proctoring", ['level' => $level]);
    }

    public function test_operator_lowers_running_session(): void
    {
        $session = $this->newSession('screen_camera', ['status' => 'in_progress', 'started_at' => now()]);
        Sanctum::actingAs($this->operator);

        $this->lower($session, 'screen')->assertOk()
            ->assertJsonPath('id', $session->id)->assertJsonPath('proctoring', 'screen');

        $this->assertSame('screen', $session->fresh()->proctoring);
        $event = $session->events()->where('type', 'proctoring_lowered')->first();
        $this->assertNotNull($event);
        $this->assertEquals([
            'from' => 'screen_camera', 'to' => 'screen',
            'user_id' => $this->operator->id, 'user_name' => $this->operator->name,
        ], $event->meta);
    }

    public function test_level_is_kept_when_the_audit_event_cannot_be_written(): void
    {
        $session = $this->newSession('screen');
        Sanctum::actingAs($this->operator);
        ExamSessionEvent::creating(fn () => throw new \RuntimeException('log failed'));

        $this->lower($session, 'none')->assertStatus(500);

        $this->assertSame('screen', $session->fresh()->proctoring);
    }

    public function test_lowering_pending_session(): void
    {
        $session = $this->newSession('screen');
        Sanctum::actingAs($this->operator);

        $this->lower($session, 'none')->assertOk()->assertJsonPath('proctoring', 'none');
        $this->assertSame('none', $session->fresh()->proctoring);
    }

    public function test_cannot_raise_or_keep_level(): void
    {
        $session = $this->newSession('screen');
        Sanctum::actingAs($this->operator);

        foreach (['screen_camera', 'screen'] as $level) {
            $this->lower($session, $level)->assertStatus(422)
                ->assertJsonPath('message', 'Nazoratni faqat pasaytirish mumkin');
        }
        $this->assertSame(0, $session->events()->count());
    }

    public function test_rejected_for_finished_session(): void
    {
        $done = $this->newSession('screen_camera', ['status' => 'completed', 'started_at' => now()->subHour()]);
        Sanctum::actingAs($this->operator);
        $this->lower($done, 'screen')->assertStatus(422)
            ->assertJsonPath('message', "Faqat boshlanmagan yoki davom etayotgan testda o'zgartiriladi");

        $expired = $this->newSession('screen_camera', ['status' => 'in_progress', 'started_at' => now()->subHours(3)]);
        Sanctum::actingAs($this->operator);
        $this->lower($expired, 'screen')->assertStatus(422)
            ->assertJsonPath('message', "Faqat boshlanmagan yoki davom etayotgan testda o'zgartiriladi");
        $this->assertSame('screen_camera', $expired->fresh()->proctoring);
    }

    public function test_auditor_and_foreign_operator_forbidden(): void
    {
        $session = $this->newSession('screen_camera');

        Sanctum::actingAs($this->makeUser('auditor', $this->org));
        $this->lower($session, 'screen')->assertForbidden();

        Sanctum::actingAs($this->makeUser('operator', $this->makeOrganization()));
        $this->lower($session, 'screen')->assertForbidden();

        $this->assertSame('screen_camera', $session->fresh()->proctoring);
    }

    public function test_index_includes_effective_level_and_code(): void
    {
        $session = $this->newSession('screen_camera');
        Sanctum::actingAs($this->operator);

        $row = $this->getJson("/api/exam-sessions?periodic_exam_id={$session->periodic_exam_id}")
            ->assertOk()->json('0');

        $this->assertSame('screen_camera', $row['effective_proctoring']);
        $this->assertSame($session->access_code, $row['access_code']);
        $this->assertNotEmpty($row['access_code']);
    }
}
