<?php

namespace Tests\Feature\Proctoring;

use App\Models\ExamSession;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ProctoringMonitoringTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function running(?Organization $org = null, string $level = 'screen', $startedAt = null): ExamSession
    {
        $exam = $this->makeExam($org, [], ['proctoring' => $level]);
        $session = $this->makeSession($exam, $this->makeEmployee($exam));
        $session->update(['status' => 'in_progress', 'started_at' => $startedAt ?? now(), 'proctoring' => $level]);

        return $session->fresh();
    }

    private function snapshot(ExamSession $session, string $kind = 'screen', $takenAt = null, string $content = 'jpegdata')
    {
        $path = "proctoring/{$session->id}/{$kind}-".uniqid().'.jpg';
        Storage::disk('local')->put($path, $content);

        return $session->snapshots()->create([
            'kind' => $kind, 'trigger' => 'periodic', 'path' => $path,
            'size_bytes' => strlen($content), 'taken_at' => $takenAt ?? now(),
        ]);
    }

    private function activeRow(ExamSession $session): array
    {
        $rows = $this->getJson('/api/monitoring/active')->assertOk()->json();

        return collect($rows)->firstWhere('id', $session->id);
    }

    public function test_active_reports_level_and_violations(): void
    {
        $session = $this->running();
        foreach (['tab_hidden', 'tab_hidden', 'resumed', 'proctoring_lowered', 'detector_unavailable'] as $type) {
            $session->logEvent($type);
        }
        Sanctum::actingAs($this->makeUser('admin'));

        $row = $this->activeRow($session);
        $this->assertSame(2, $row['violations']);
        $this->assertSame('screen', $row['proctoring']);
    }

    public function test_screen_stale(): void
    {
        $session = $this->running(null, 'screen', now()->subMinutes(4));
        Sanctum::actingAs($this->makeUser('admin'));
        $this->assertTrue($this->activeRow($session)['screen_stale']);

        $this->snapshot($session, 'screen', now()->subMinute());
        $this->assertFalse($this->activeRow($session)['screen_stale']);

        $fresh = $this->running(null, 'screen', now()->subMinutes(2));
        $this->assertFalse($this->activeRow($fresh)['screen_stale']);

        $none = $this->running(null, 'none', now()->subMinutes(4));
        $this->assertFalse($this->activeRow($none)['screen_stale']);
    }

    public function test_finished_includes_violations(): void
    {
        $session = $this->running(null, 'screen_camera');
        $session->update(['status' => 'completed', 'finished_at' => now()]);
        $session->logEvent('face_missing');
        $session->logEvent('copy_attempt');
        $session->logEvent('resumed');
        Sanctum::actingAs($this->makeUser('admin'));

        $row = collect($this->getJson('/api/monitoring/finished')->assertOk()->json('data'))->firstWhere('id', $session->id);
        $this->assertSame(2, $row['violations']);
        $this->assertSame('screen_camera', $row['proctoring']);
    }

    public function test_show_includes_events_snapshots_and_client(): void
    {
        $session = $this->running();
        $session->update(['start_ip' => '127.0.0.1', 'start_user_agent' => 'TestAgent/1.0']);
        $session->events()->create(['type' => 'window_blur', 'occurred_at' => now()->subMinutes(2)]);
        $session->events()->create(['type' => 'tab_hidden', 'occurred_at' => now()->subMinutes(5), 'meta' => ['x' => 1]]);
        $snap = $this->snapshot($session, 'camera');
        Sanctum::actingAs($this->makeUser('admin'));

        $json = $this->getJson("/api/monitoring/sessions/{$session->id}")->assertOk()
            ->assertJsonPath('proctoring', 'screen')
            ->assertJsonPath('start_ip', '127.0.0.1')
            ->assertJsonPath('start_user_agent', 'TestAgent/1.0')
            ->assertJsonPath('has_employee_photo', false)
            ->json();

        $this->assertSame(['tab_hidden', 'window_blur'], array_column($json['events'], 'type'));
        $this->assertSame(['x' => 1], $json['events'][0]['meta']);
        $this->assertSame([$snap->id], array_column($json['snapshots'], 'id'));
        $this->assertSame('camera', $json['snapshots'][0]['kind']);
        $this->assertSame('periodic', $json['snapshots'][0]['trigger']);
        $this->assertArrayHasKey('taken_at', $json['snapshots'][0]);
        $this->assertArrayNotHasKey('path', $json['snapshots'][0]);
    }

    public function test_snapshot_image_access(): void
    {
        $org = $this->makeOrganization();
        $session = $this->running($org);
        $snap = $this->snapshot($session);
        $other = $this->snapshot($this->running($org));

        Sanctum::actingAs($this->makeUser('auditor', $org));
        $this->get("/api/monitoring/sessions/{$session->id}/snapshots/{$snap->id}")
            ->assertOk()->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get("/api/monitoring/sessions/{$session->id}/snapshots/{$other->id}")->assertNotFound();

        Sanctum::actingAs($this->makeUser('auditor', $this->makeOrganization()));
        $this->get("/api/monitoring/sessions/{$session->id}/snapshots/{$snap->id}")->assertForbidden();
    }

    public function test_snapshot_image_404_when_file_missing(): void
    {
        $session = $this->running();
        $snap = $this->snapshot($session);
        Storage::disk('local')->delete($snap->path);
        Sanctum::actingAs($this->makeUser('admin'));

        $this->get("/api/monitoring/sessions/{$session->id}/snapshots/{$snap->id}")->assertNotFound();
    }

    public function test_employee_photo_access(): void
    {
        $org = $this->makeOrganization();
        $session = $this->running($org);
        Storage::disk('local')->put('employee-photos/rasm.jpg', 'jpegdata');
        $session->employee->update(['photo_path' => 'employee-photos/rasm.jpg']);
        $url = "/api/monitoring/sessions/{$session->id}/employee-photo";

        Sanctum::actingAs($this->makeUser('auditor', $org));
        $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        Sanctum::actingAs($this->makeUser('operator', $org));
        $this->get($url)->assertOk();

        Sanctum::actingAs($this->makeUser('operator', $this->makeOrganization()));
        $this->get($url)->assertForbidden();

        Sanctum::actingAs($this->makeUser('registrar', $org));
        $this->getJson($url)->assertForbidden();
    }

    public function test_employee_photo_404_when_absent(): void
    {
        $session = $this->running();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->getJson("/api/monitoring/sessions/{$session->id}/employee-photo")
            ->assertNotFound()->assertJsonPath('message', 'Rasm yo\'q');
    }
}
