<?php

namespace Tests\Feature\Deletion;

use App\Models\Certificate;
use App\Models\Department;
use App\Models\Employee;
use App\Models\ExamResult;
use App\Models\ExamType;
use App\Models\Organization;
use App\Models\Position;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class DeletionRulesTest extends TestCase
{
    use RefreshDatabase, CertificateFixtures;

    public function test_deleting_department_keeps_employees(): void
    {
        $exam = $this->makeExam();
        $employee = $this->makeEmployee($exam);
        Sanctum::actingAs($this->makeUser('operator', $exam->organization));

        $this->deleteJson("/api/departments/{$employee->department_id}")->assertOk();

        $this->assertNotNull($employee->fresh());
        $this->assertNull($employee->fresh()->department_id);
    }

    public function test_position_in_use_cannot_be_deleted(): void
    {
        $exam = $this->makeExam();
        $employee = $this->makeEmployee($exam);
        Sanctum::actingAs($this->makeUser('operator', $exam->organization));

        $this->deleteJson("/api/positions/{$employee->position_id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', "Bu lavozimda 1 ta xodim bor. Avval ularni boshqa lavozimga o'tkazing.");
        $this->assertNotNull(Position::find($employee->position_id));
        $this->assertNotNull($employee->fresh());

        $free = Position::create(['organization_id' => $exam->organization_id, 'name' => 'Bo\'sh lavozim']);
        $this->deleteJson("/api/positions/{$free->id}")->assertOk();
        $this->assertNull(Position::find($free->id));
    }

    public function test_exam_type_in_use_cannot_be_deleted(): void
    {
        $exam = $this->makeExam();
        Sanctum::actingAs($this->makeUser('operator', $exam->organization));

        $this->deleteJson("/api/exam-types/{$exam->exam_type_id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', "Bu turda 1 ta davriy imtihon bor. Avval ularni o'chiring.");
        $this->assertNotNull(ExamType::find($exam->exam_type_id));

        $unused = ExamType::create(['organization_id' => $exam->organization_id, 'name' => 'Ishlatilmagan tur']);
        $this->deleteJson("/api/exam-types/{$unused->id}")->assertOk();
        $this->assertNull(ExamType::find($unused->id));
    }

    public function test_lists_include_counts(): void
    {
        $exam = $this->makeExam();
        $employee = $this->makeEmployee($exam);
        $result = $this->makeResult($exam, 'good', $employee);
        $this->makeCertificate($result);
        Sanctum::actingAs($this->makeUser('admin'));

        $this->getJson("/api/departments?organization_id={$exam->organization_id}")->assertOk()->assertJsonPath('0.employees_count', 1);
        $this->getJson("/api/positions?organization_id={$exam->organization_id}")->assertOk()->assertJsonPath('0.employees_count', 1);
        $this->getJson("/api/periodic-exams?organization_id={$exam->organization_id}")
            ->assertOk()
            ->assertJsonPath('0.results_count', 1)
            ->assertJsonPath('0.certificates_count', 1);
        $org = collect($this->getJson('/api/organizations')->assertOk()->json())->firstWhere('id', $exam->organization_id);
        $this->assertSame(1, $org['employees_count']);
        $this->assertSame(1, $org['periodic_exams_count']);
    }

    public function test_deleting_organization_with_staff_still_works(): void
    {
        $exam = $this->makeExam();
        $employee = $this->makeEmployee($exam);
        $result = $this->makeResult($exam, 'good', $employee);
        $this->makeCertificate($result);
        $orgId = $exam->organization_id;
        Sanctum::actingAs($this->makeUser('admin'));

        $this->deleteJson("/api/organizations/{$orgId}")->assertOk();

        $this->assertNull(Organization::find($orgId));
        $this->assertSame(0, Employee::where('organization_id', $orgId)->count());
        $this->assertSame(0, Department::where('organization_id', $orgId)->count());
        $this->assertSame(0, Position::where('organization_id', $orgId)->count());
        $this->assertSame(0, ExamResult::count());
        $this->assertSame(0, Certificate::count());
    }
}
