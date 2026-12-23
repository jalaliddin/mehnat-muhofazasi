<?php

namespace Tests\Feature\Retakes;

use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\PeriodicExam;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class RetakeSessionSchemaTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private function makeRetakeSession(PeriodicExam $exam, ExamResult $result, array $attrs = []): ExamSession
    {
        return ExamSession::create(array_merge([
            'periodic_exam_id'    => $exam->id,
            'employee_id'         => $result->employee_id,
            'retake_of_result_id' => $result->id,
            'token'               => Str::random(48),
            'status'              => 'pending',
            'duration_minutes'    => 30,
            'total_points'        => 0,
        ], $attrs));
    }

    public function test_database_rejects_second_primary_session(): void
    {
        $exam = $this->makeExam();
        $employee = $this->makeEmployee($exam);
        $this->makeSession($exam, $employee);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->makeSession($exam, $employee);
    }

    public function test_multiple_retake_sessions_allowed(): void
    {
        $exam = $this->makeExam();
        $failed = $this->makeResult($exam, 'unsatisfactory');
        $this->makeSession($exam, $failed->employee);

        $this->makeRetakeSession($exam, $failed, ['status' => 'expired']);
        $this->makeRetakeSession($exam, $failed);

        $this->assertSame(3, ExamSession::count());
    }

    public function test_deleting_failed_result_deletes_its_retake_sessions(): void
    {
        $exam = $this->makeExam();
        $failed = $this->makeResult($exam, 'unsatisfactory');
        $primary = $this->makeSession($exam, $failed->employee);
        $retake = $this->makeRetakeSession($exam, $failed);

        $failed->delete();

        $this->assertNull(ExamSession::find($retake->id));
        $this->assertNotNull(ExamSession::find($primary->id));
    }

    public function test_generate_keeps_retake_sessions_and_creates_primary(): void
    {
        $exam = $this->makeExam();
        $failed = $this->makeResult($exam, 'unsatisfactory');
        $exam->employees()->attach($failed->employee_id);
        $retake = $this->makeRetakeSession($exam, $failed);
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/exam-sessions/generate', ['periodic_exam_id' => $exam->id])->assertOk();

        $this->assertNotNull(ExamSession::find($retake->id));
        $this->assertSame(1, ExamSession::where('employee_id', $failed->employee_id)->whereNull('retake_of_result_id')->count());
    }

    public function test_generate_does_not_delete_retake_sessions_of_non_participants(): void
    {
        $exam = $this->makeExam();
        $failed = $this->makeResult($exam, 'unsatisfactory');
        $retake = $this->makeRetakeSession($exam, $failed);
        $exam->employees()->attach($this->makeEmployee($exam, 'Ishtirokchi')->id);
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/exam-sessions/generate', ['periodic_exam_id' => $exam->id])->assertOk();

        $this->assertNotNull(ExamSession::find($retake->id));
    }

    public function test_effective_status_reports_expired_after_deadline(): void
    {
        $exam = $this->makeExam();
        $failed = $this->makeResult($exam, 'unsatisfactory');
        $stale = $this->makeRetakeSession($exam, $failed, ['status' => 'in_progress', 'started_at' => now()->subMinutes(31)]);
        $pending = $this->makeRetakeSession($exam, $failed);

        $this->assertSame('expired', $stale->effective_status);
        $this->assertFalse($stale->isActive());
        $this->assertSame('pending', $pending->effective_status);
        $this->assertTrue($pending->isActive());
    }
}
