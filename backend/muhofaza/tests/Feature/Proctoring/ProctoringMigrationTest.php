<?php

namespace Tests\Feature\Proctoring;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

/** Migratsiya DDL bajaradi — DatabaseMigrations. */
class ProctoringMigrationTest extends TestCase
{
    use CertificateFixtures, DatabaseMigrations;

    public function test_up_marks_already_started_sessions_as_unproctored(): void
    {
        $exam = $this->makeExam();
        $ids = [];
        foreach (['pending', 'in_progress', 'completed', 'expired'] as $status) {
            $session = $this->makeSession($exam, $this->makeEmployee($exam, $status));
            $session->update(['status' => $status]);
            $ids[$status] = $session->id;
        }

        $migration = require database_path('migrations/2026_12_23_200002_add_proctoring.php');
        $migration->down();
        $migration->up();

        $levels = DB::table('exam_sessions')->pluck('proctoring', 'id');
        $this->assertNull($levels[$ids['pending']]);
        $this->assertSame('none', $levels[$ids['in_progress']]);
        $this->assertSame('none', $levels[$ids['completed']]);
        $this->assertSame('none', $levels[$ids['expired']]);
    }
}
