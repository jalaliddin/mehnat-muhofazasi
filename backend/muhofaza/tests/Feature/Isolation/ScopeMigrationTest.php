<?php

namespace Tests\Feature\Isolation;

use App\Models\ExamSession;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Migratsiya DDL bajaradi — DatabaseMigrations. Har test eski shaklda (turlar va bazalar tashkilotsiz)
 * ma'lumot yozadi va migratsiyani ishga tushiradi.
 */
class ScopeMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private object $migration;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migration = require database_path('migrations/2026_12_16_000002_scope_exam_types_and_banks_to_organizations.php');
        $this->migration->down();

        $this->userId = DB::table('users')->insertGetId([
            'name' => 'Admin', 'username' => 'admin_m', 'email' => 'admin_m@example.test', 'password' => 'x', 'role' => 'admin',
        ]);
    }

    private function org(string $code): int
    {
        return DB::table('organizations')->insertGetId(['name' => "Org {$code}", 'code' => $code]);
    }

    private function type(string $name = 'Mehnat muhofazasi'): int
    {
        return DB::table('exam_types')->insertGetId([
            'name' => $name, 'frequency_months' => 12, 'duration_minutes' => 25, 'passing_score' => 70,
            'program_name' => 'Dastur', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** @return array{0:int, 1:list<int>} bank id va savol id lari */
    private function bank(string $name, int $questions = 3): array
    {
        $bankId = DB::table('question_banks')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        $ids = [];
        for ($i = 1; $i <= $questions; $i++) {
            $ids[] = DB::table('questions')->insertGetId([
                'question_bank_id' => $bankId, 'question_text' => "{$name} savol {$i}",
                'options' => json_encode([['key' => 'A', 'text' => 'Ha'], ['key' => 'B', 'text' => "Yo'q"]]),
                'correct_option' => 'A', 'points' => $i, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return [$bankId, $ids];
    }

    private function compose(int $typeId, int $bankId, int $count): void
    {
        DB::table('exam_type_question_bank')->insert([
            'exam_type_id' => $typeId, 'question_bank_id' => $bankId, 'question_count' => $count,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function exam(int $orgId, int $typeId): int
    {
        return DB::table('periodic_exams')->insertGetId([
            'organization_id' => $orgId, 'exam_type_id' => $typeId, 'title' => 'Imtihon',
            'exam_date' => '2026-11-07', 'frequency_months' => 12, 'next_exam_date' => '2027-11-07',
            'status' => 'planned', 'created_by' => $this->userId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Sessiya yaratadi va berilgan savolga javob yozadi; exam_session_questions.id ni qaytaradi. */
    private function answered(int $examId, int $orgId, int $questionId): int
    {
        $dept = DB::table('departments')->insertGetId(['organization_id' => $orgId, 'name' => 'Bo\'lim']);
        $pos = DB::table('positions')->insertGetId(['organization_id' => $orgId, 'name' => 'Lavozim']);
        $emp = DB::table('employees')->insertGetId([
            'organization_id' => $orgId, 'department_id' => $dept, 'position_id' => $pos, 'full_name' => 'Xodim', 'is_active' => true,
        ]);
        $session = DB::table('exam_sessions')->insertGetId([
            'periodic_exam_id' => $examId, 'employee_id' => $emp, 'token' => Str::random(48), 'access_code' => ExamSession::newAccessCode(), 'status' => 'completed',
            'duration_minutes' => 30, 'total_points' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('exam_session_questions')->insertGetId([
            'exam_session_id' => $session, 'question_id' => $questionId, 'question_order' => 1,
            'shuffled_options' => json_encode([['key' => 'A', 'text' => 'Ha']]), 'selected_option' => 'A',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function bankOrg(int $bankId): ?int
    {
        return DB::table('question_banks')->where('id', $bankId)->value('organization_id');
    }

    public function test_type_used_by_two_orgs_is_split(): void
    {
        [$a, $b] = [$this->org('A'), $this->org('B')];
        $type = $this->type();
        [$bank] = $this->bank('Elektr');
        $this->compose($type, $bank, 2);
        $this->exam($a, $type);
        $examB = $this->exam($b, $type);

        $this->migration->up();

        $this->assertSame($a, DB::table('exam_types')->where('id', $type)->value('organization_id'));
        $copy = DB::table('periodic_exams')->where('id', $examB)->value('exam_type_id');
        $this->assertNotSame($type, $copy);
        $copyRow = DB::table('exam_types')->find($copy);
        $this->assertSame($b, $copyRow->organization_id);
        $this->assertSame(['Mehnat muhofazasi', 25, 70, 'Dastur'], [$copyRow->name, $copyRow->duration_minutes, $copyRow->passing_score, $copyRow->program_name]);

        $copyComposition = DB::table('exam_type_question_bank')->where('exam_type_id', $copy)->first();
        $this->assertSame(2, $copyComposition->question_count);
        $this->assertSame($b, $this->bankOrg($copyComposition->question_bank_id));
        $this->assertSame($bank, DB::table('exam_type_question_bank')->where('exam_type_id', $type)->value('question_bank_id'));
        $this->assertSame($a, $this->bankOrg($bank));
    }

    public function test_shared_bank_is_copied_with_questions(): void
    {
        [$a, $b] = [$this->org('A'), $this->org('B')];
        [$typeA, $typeB] = [$this->type('Turi A'), $this->type('Turi B')];
        [$bank] = $this->bank('Elektr', 3);
        $this->compose($typeA, $bank, 3);
        $this->compose($typeB, $bank, 3);
        $this->exam($a, $typeA);
        $this->exam($b, $typeB);

        $this->migration->up();

        $copyId = DB::table('exam_type_question_bank')->where('exam_type_id', $typeB)->value('question_bank_id');
        $this->assertNotSame($bank, $copyId);
        $this->assertSame($b, $this->bankOrg($copyId));
        $this->assertSame('Elektr', DB::table('question_banks')->where('id', $copyId)->value('name'));
        $fields = fn ($id) => DB::table('questions')->where('question_bank_id', $id)->orderBy('id')
            ->get(['question_text', 'options', 'correct_option', 'points'])->map(fn ($q) => (array) $q)->all();
        $this->assertCount(3, $fields($copyId));
        $this->assertEquals($fields($bank), $fields($copyId));
    }

    public function test_history_points_to_own_copies(): void
    {
        [$a, $b] = [$this->org('A'), $this->org('B')];
        [$typeA, $typeB] = [$this->type('Turi A'), $this->type('Turi B')];
        [$bank, $questions] = $this->bank('Elektr', 2);
        $this->compose($typeA, $bank, 2);
        $this->compose($typeB, $bank, 2);
        $answerA = $this->answered($this->exam($a, $typeA), $a, $questions[0]);
        $answerB = $this->answered($this->exam($b, $typeB), $b, $questions[0]);

        $this->migration->up();

        $this->assertSame($questions[0], DB::table('exam_session_questions')->where('id', $answerA)->value('question_id'));
        $bQuestion = DB::table('exam_session_questions')->where('id', $answerB)->value('question_id');
        $this->assertNotSame($questions[0], $bQuestion);
        $bQuestionBank = DB::table('questions')->where('id', $bQuestion)->value('question_bank_id');
        $this->assertSame($b, $this->bankOrg($bQuestionBank));
        $this->assertSame('Elektr savol 1', DB::table('questions')->where('id', $bQuestion)->value('question_text'));
    }

    public function test_unused_type_and_bank_copied_to_every_org(): void
    {
        $orgs = [$this->org('A'), $this->org('B'), $this->org('C')];
        $this->type('Ishlatilmagan');
        $this->bank('Zaxira', 1);

        $this->migration->up();

        foreach ($orgs as $org) {
            $this->assertSame(1, DB::table('exam_types')->where('organization_id', $org)->where('name', 'Ishlatilmagan')->count());
            $bankId = DB::table('question_banks')->where('organization_id', $org)->where('name', 'Zaxira')->value('id');
            $this->assertNotNull($bankId);
            $this->assertSame(1, DB::table('questions')->where('question_bank_id', $bankId)->count());
        }
    }

    public function test_bank_used_only_in_history_goes_to_that_org(): void
    {
        [$a, $b] = [$this->org('A'), $this->org('B')];
        $this->org('C');
        $type = $this->type();
        [$bank, $questions] = $this->bank('Eski', 1);
        $this->exam($a, $type);
        $this->answered($this->exam($b, $type), $b, $questions[0]);

        $this->migration->up();

        $this->assertSame(1, DB::table('question_banks')->where('name', 'Eski')->count());
        $this->assertSame($b, $this->bankOrg($bank));
    }

    public function test_single_org_gets_everything_without_copies(): void
    {
        $a = $this->org('A');
        $type = $this->type();
        [$bank] = $this->bank('Elektr');
        $this->compose($type, $bank, 2);
        $this->exam($a, $type);

        $this->migration->up();

        $this->assertSame(1, DB::table('exam_types')->count());
        $this->assertSame(1, DB::table('question_banks')->count());
        $this->assertSame(3, DB::table('questions')->count());
        $this->assertSame($a, $this->bankOrg($bank));
    }

    public function test_up_is_rerunnable(): void
    {
        [$a, $b] = [$this->org('A'), $this->org('B')];
        $type = $this->type();
        [$bank] = $this->bank('Elektr');
        $this->compose($type, $bank, 2);
        $this->exam($a, $type);
        $this->exam($b, $type);
        $this->type('Ishlatilmagan');

        $this->migration->up();
        $counts = [DB::table('exam_types')->count(), DB::table('question_banks')->count(), DB::table('questions')->count()];
        $this->migration->up();

        $this->assertSame($counts, [DB::table('exam_types')->count(), DB::table('question_banks')->count(), DB::table('questions')->count()]);
        $this->assertSame([4, 2, 6], $counts);
    }

    public function test_down_restores_global_unique_names(): void
    {
        [$a, $b] = [$this->org('A'), $this->org('B')];
        $this->bank('Zaxira', 1);
        $this->migration->up();

        $this->migration->down();

        $this->assertFalse(Schema::hasColumn('exam_types', 'organization_id'));
        $this->assertFalse(Schema::hasColumn('question_banks', 'organization_id'));
        $names = DB::table('question_banks')->orderBy('id')->pluck('name')->all();
        $this->assertCount(2, $names);
        $this->assertSame('Zaxira', $names[0]);
        $this->assertMatchesRegularExpression('/^Zaxira \(ID \d+\)$/', $names[1]);

        $this->migration->up();
        $this->assertTrue(Schema::hasColumn('question_banks', 'organization_id'));
    }
}
