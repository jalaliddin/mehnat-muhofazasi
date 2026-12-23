<?php

namespace Tests\Feature\Proctoring;

use App\Models\ExamSession;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

/** Migratsiya DDL bajaradi — DatabaseMigrations. */
class AccessCodeMigrationTest extends TestCase
{
    use CertificateFixtures, DatabaseMigrations;

    public function test_up_backfills_existing_sessions(): void
    {
        $exam = $this->makeExam();
        $this->makeSession($exam, $this->makeEmployee($exam, 'Bir'));
        $this->makeSession($exam, $this->makeEmployee($exam, 'Ikki'));

        $migration = require database_path('migrations/2026_12_23_200001_add_access_code_to_exam_sessions.php');
        $migration->down();
        $migration->up();

        $codes = DB::table('exam_sessions')->pluck('access_code');
        $this->assertCount(2, $codes);
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{8}$/', $code);
        }
        $this->assertCount(2, $codes->unique());

        $this->expectException(QueryException::class);
        DB::table('exam_sessions')->insert([
            'periodic_exam_id' => $exam->id,
            'employee_id'      => $this->makeEmployee($exam, 'Uch')->id,
            'token'            => Str::random(48),
            'access_code'      => null,
            'status'           => 'pending',
            'duration_minutes' => 30,
            'total_points'     => 0,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);
    }
}
