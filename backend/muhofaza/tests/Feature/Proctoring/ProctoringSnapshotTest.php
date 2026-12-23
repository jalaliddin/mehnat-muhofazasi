<?php

namespace Tests\Feature\Proctoring;

use App\Models\ExamSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ProctoringSnapshotTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function newSession(string $level): ExamSession
    {
        $exam = $this->makeExam(null, [], ['proctoring' => $level]);

        return $this->makeSession($exam, $this->makeEmployee($exam));
    }

    private function begin(ExamSession $session): void
    {
        $this->postJson("/api/public/exam-sessions/{$session->token}/start")->assertOk();
    }

    private function upload(ExamSession $session, string $kind, string $trigger = 'periodic', ?UploadedFile $file = null)
    {
        return $this->post("/api/public/exam-sessions/{$session->token}/snapshots", [
            'kind'    => $kind,
            'trigger' => $trigger,
            'image'   => $file ?? UploadedFile::fake()->image('a.jpg', 100, 100),
        ], ['Accept' => 'application/json']);
    }

    public function test_selfie_before_start_replaces_previous(): void
    {
        $session = $this->newSession('screen_camera');

        $first = $this->upload($session, 'selfie', 'selfie')->assertCreated()->json('id');
        $firstPath = $session->snapshots()->findOrFail($first)->path;
        $this->upload($session, 'selfie', 'selfie')->assertCreated();

        $this->assertSame(1, $session->snapshots()->count());
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($session->snapshots()->first()->path);
        $this->getJson("/api/public/exam-sessions/{$session->token}")->assertJsonPath('has_selfie', true);
    }

    public function test_selfie_rejected_after_start(): void
    {
        $session = $this->newSession('screen_camera');
        $this->upload($session, 'selfie', 'selfie')->assertCreated();
        $this->begin($session);

        $this->upload($session, 'selfie', 'selfie')
            ->assertStatus(422)->assertJsonPath('message', 'Selfi faqat test boshlanishidan oldin olinadi');
    }

    public function test_camera_kinds_rejected_when_level_is_screen(): void
    {
        $session = $this->newSession('screen');
        $this->begin($session);

        foreach (['selfie', 'camera'] as $kind) {
            $this->upload($session, $kind)
                ->assertStatus(422)->assertJsonPath('message', 'Bu testda kamera nazorati yoqilmagan');
        }
    }

    public function test_snapshots_rejected_when_level_is_none(): void
    {
        $session = $this->newSession('none');
        $this->begin($session);

        $this->upload($session, 'screen')
            ->assertStatus(422)->assertJsonPath('message', 'Bu testda nazorat yoqilmagan');
    }

    public function test_screen_snapshot_saved_while_running(): void
    {
        $session = $this->newSession('screen');
        $this->begin($session);

        $id = $this->upload($session, 'screen', 'blur')->assertCreated()->json('id');

        $snapshot = $session->snapshots()->findOrFail($id);
        $this->assertStringStartsWith("proctoring/{$session->id}/screen-", $snapshot->path);
        $this->assertGreaterThan(0, $snapshot->size_bytes);
        Storage::disk('local')->assertExists($snapshot->path);
    }

    public function test_snapshot_rejected_after_deadline(): void
    {
        $session = $this->newSession('screen');
        $this->begin($session);
        $this->travel(31)->minutes();

        $this->upload($session, 'screen')
            ->assertStatus(422)->assertJsonPath('message', 'Test boshlanmagan yoki yakunlangan');
    }

    public function test_snapshot_rejected_before_start_for_running_kinds(): void
    {
        $session = $this->newSession('screen');

        $this->upload($session, 'screen')
            ->assertStatus(422)->assertJsonPath('message', 'Test boshlanmagan yoki yakunlangan');
    }

    public function test_image_over_400kb_rejected(): void
    {
        $session = $this->newSession('screen');
        $this->begin($session);

        $this->upload($session, 'screen', 'periodic', UploadedFile::fake()->image('a.jpg')->size(401))->assertStatus(422);
        $this->upload($session, 'screen', 'periodic', UploadedFile::fake()->image('a.png'))->assertStatus(422);
        $this->assertSame(0, $session->snapshots()->count());
    }

    public function test_snapshot_limit_is_per_token(): void
    {
        $session = $this->newSession('screen');
        $other = $this->newSession('screen');
        $this->begin($session);
        $this->begin($other);

        for ($i = 0; $i < 20; $i++) {
            $this->upload($session, 'screen')->assertCreated();
        }
        $this->upload($session, 'screen')->assertStatus(429);
        $this->upload($other, 'screen')->assertCreated();
    }
}
