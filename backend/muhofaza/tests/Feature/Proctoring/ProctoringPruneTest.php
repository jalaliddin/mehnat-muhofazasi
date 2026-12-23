<?php

namespace Tests\Feature\Proctoring;

use App\Models\ExamSession;
use App\Models\ExamSessionSnapshot;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ProctoringPruneTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function newSession(): ExamSession
    {
        $exam = $this->makeExam(null, [], ['proctoring' => 'screen_camera']);

        return $this->makeSession($exam, $this->makeEmployee($exam));
    }

    private function snapshot(ExamSession $session, int $daysOld, bool $withFile = true): ExamSessionSnapshot
    {
        $path = "proctoring/{$session->id}/camera-".uniqid().'.jpg';
        if ($withFile) {
            Storage::disk('local')->put($path, 'x');
        }

        return $session->snapshots()->create([
            'kind' => 'camera', 'trigger' => 'periodic', 'path' => $path,
            'size_bytes' => 1, 'taken_at' => now()->subDays($daysOld),
        ]);
    }

    /** Faylni eski qilib qo'yadi (10 daqiqalik himoyadan o'tishi uchun). */
    private function putOld(string $path): void
    {
        Storage::disk('local')->put($path, 'x');
        touch(Storage::disk('local')->path($path), now()->subHour()->getTimestamp());
    }

    public function test_prunes_snapshots_older_than_retention(): void
    {
        $session = $this->newSession();
        $old = $this->snapshot($session, 91);
        $fresh = $this->snapshot($session, 89);

        $this->artisan('proctoring:prune')->expectsOutput("O'chirildi: 1 surat")->assertSuccessful();

        $this->assertDatabaseMissing('exam_session_snapshots', ['id' => $old->id]);
        Storage::disk('local')->assertMissing($old->path);
        $this->assertDatabaseHas('exam_session_snapshots', ['id' => $fresh->id]);
        Storage::disk('local')->assertExists($fresh->path);
    }

    public function test_uses_configured_days(): void
    {
        config(['proctoring.retention_days' => 30]);
        $snapshot = $this->snapshot($this->newSession(), 31);

        $this->artisan('proctoring:prune')->assertSuccessful();

        $this->assertDatabaseMissing('exam_session_snapshots', ['id' => $snapshot->id]);
        Storage::disk('local')->assertMissing($snapshot->path);
    }

    public function test_removes_orphans(): void
    {
        $session = $this->newSession();
        $kept = $this->snapshot($session, 1);
        $noFile = $this->snapshot($session, 1, false);
        $strayPath = "proctoring/{$session->id}/stray.jpg";
        $this->putOld($strayPath);
        $this->putOld('proctoring/999999/camera-a.jpg');

        $this->artisan('proctoring:prune')->expectsOutput("O'chirildi: 3 surat")->assertSuccessful();

        $this->assertDatabaseMissing('exam_session_snapshots', ['id' => $noFile->id]);
        Storage::disk('local')->assertMissing($strayPath);
        Storage::disk('local')->assertMissing('proctoring/999999/camera-a.jpg');
        $this->assertFalse(Storage::disk('local')->exists('proctoring/999999'));
        $this->assertDatabaseHas('exam_session_snapshots', ['id' => $kept->id]);
        Storage::disk('local')->assertExists($kept->path);
    }

    public function test_recent_stray_files_are_left_alone(): void
    {
        $session = $this->newSession();
        $recentPath = "proctoring/{$session->id}/camera-new.jpg";
        $oldPath = "proctoring/{$session->id}/camera-old.jpg";
        Storage::disk('local')->put($recentPath, 'x');
        $this->putOld($oldPath);
        Storage::disk('local')->put('proctoring/999999/camera-new.jpg', 'x');

        $this->artisan('proctoring:prune')->expectsOutput("O'chirildi: 1 surat")->assertSuccessful();

        Storage::disk('local')->assertExists($recentPath);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists('proctoring/999999/camera-new.jpg');
    }

    public function test_destroying_pending_session_deletes_files(): void
    {
        $session = $this->newSession();
        $this->post("/api/public/exam-sessions/{$session->token}/snapshots", [
            'kind' => 'selfie', 'trigger' => 'selfie', 'image' => UploadedFile::fake()->image('a.jpg', 100, 100),
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->assertNotEmpty(Storage::disk('local')->allFiles("proctoring/{$session->id}"));

        Sanctum::actingAs($this->makeUser('admin'));
        $this->deleteJson("/api/exam-sessions/{$session->id}")->assertOk();

        $this->assertFalse(Storage::disk('local')->exists("proctoring/{$session->id}"));
        $this->assertEmpty(Storage::disk('local')->allFiles("proctoring/{$session->id}"));
    }

    public function test_prune_is_scheduled_daily(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains((string) $e->command, 'proctoring:prune'));

        $this->assertNotNull($event, 'proctoring:prune rejalashtirilmagan');
        $this->assertSame('0 3 * * *', $event->expression);
        $this->assertSame('Asia/Tashkent', $event->timezone);
    }
}
