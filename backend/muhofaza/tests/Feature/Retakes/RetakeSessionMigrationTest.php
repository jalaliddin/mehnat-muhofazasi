<?php

namespace Tests\Feature\Retakes;

use App\Models\ExamSession;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class RetakeSessionMigrationTest extends TestCase
{
    use CertificateFixtures, DatabaseMigrations;

    public function test_up_resumes_after_partial_run_and_rerun_is_safe(): void
    {
        $exam = $this->makeExam();
        $employee = $this->makeEmployee($exam);
        $primary = $this->makeSession($exam, $employee);

        $migration = require database_path('migrations/2026_12_23_100000_add_retake_to_exam_sessions.php');
        $migration->down();
        $migration->down();

        // Deploy yarim yo'lda to'xtagan: indeks qo'shilib, eski unique olib tashlangan, qolgani bajarilmagan.
        Schema::table('exam_sessions', function (Blueprint $t) {
            $t->index('periodic_exam_id');
            $t->dropUnique(['periodic_exam_id', 'employee_id']);
        });

        $migration->up();
        $migration->up();

        $this->assertNotNull(ExamSession::find($primary->id));
        $this->assertContains(
            'exam_sessions_periodic_exam_id_employee_id_primary_slot_unique',
            collect(Schema::getIndexes('exam_sessions'))->pluck('name')->all()
        );

        $failed = $this->makeResult($exam, 'unsatisfactory', $employee);
        ExamSession::create(['periodic_exam_id' => $exam->id, 'employee_id' => $employee->id, 'retake_of_result_id' => $failed->id,
            'token' => Str::random(48), 'duration_minutes' => 30, 'total_points' => 0]);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->makeSession($exam, $employee);
    }
}
