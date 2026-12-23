<?php

namespace Tests\Feature\ClientOrganizations;

use App\Models\ClientOrganization;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\Position;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class EmployeeClientOrganizationTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private const FOREIGN = "O'quvchi tashkiloti xodim tashkilotiga tegishli emas";

    private function position(Organization $org): Position
    {
        return Position::create(['organization_id' => $org->id, 'name' => 'Elektromontyor']);
    }

    private function client(Organization $org, string $name = 'Xorazm elektr'): ClientOrganization
    {
        return ClientOrganization::create(['organization_id' => $org->id, 'name' => $name]);
    }

    public function test_employee_without_department_with_client_organization(): void
    {
        $org = $this->makeOrganization();
        $client = $this->client($org);
        Sanctum::actingAs($this->makeUser('operator', $org));

        $id = $this->postJson('/api/employees', [
            'full_name' => 'Karimov Anvar', 'position_id' => $this->position($org)->id,
            'client_organization_id' => $client->id, 'is_active' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('department_id', null)
            ->assertJsonPath('client_organization.name', 'Xorazm elektr')
            ->json('id');

        $this->getJson("/api/employees/{$id}")->assertOk()->assertJsonPath('client_organization.name', 'Xorazm elektr');
        $this->getJson('/api/employees')->assertOk()->assertJsonPath('0.client_organization.name', 'Xorazm elektr');
    }

    public function test_department_can_be_cleared_and_client_changed_on_update(): void
    {
        $exam = $this->makeExam();
        $employee = $this->makeEmployee($exam);
        $client = $this->client($exam->organization);
        Sanctum::actingAs($this->makeUser('operator', $exam->organization));

        $this->putJson("/api/employees/{$employee->id}", ['department_id' => null, 'client_organization_id' => $client->id])
            ->assertOk()
            ->assertJsonPath('department_id', null)
            ->assertJsonPath('client_organization_id', $client->id);

        $this->putJson("/api/employees/{$employee->id}", ['client_organization_id' => null])
            ->assertOk()
            ->assertJsonPath('client_organization_id', null);
    }

    public function test_foreign_client_organization_is_rejected(): void
    {
        $exam = $this->makeExam();
        $org = $exam->organization;
        $foreign = $this->client($this->makeOrganization(), 'Begona');
        $employee = $this->makeEmployee($exam);
        Sanctum::actingAs($this->makeUser('operator', $org));

        $this->postJson('/api/employees', [
            'full_name' => 'X', 'position_id' => $employee->position_id, 'client_organization_id' => $foreign->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['client_organization_id' => self::FOREIGN]);

        $this->putJson("/api/employees/{$employee->id}", ['client_organization_id' => $foreign->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['client_organization_id' => self::FOREIGN]);
        $this->assertNull($employee->fresh()->client_organization_id);
    }

    public function test_filter_by_client_organization(): void
    {
        $exam = $this->makeExam();
        $a = $this->client($exam->organization, 'A korxona');
        $b = $this->client($exam->organization, 'B korxona');
        $this->makeEmployee($exam, 'A xodimi')->update(['client_organization_id' => $a->id]);
        $this->makeEmployee($exam, 'B xodimi')->update(['client_organization_id' => $b->id]);
        Sanctum::actingAs($this->makeUser('operator', $exam->organization));

        $this->getJson("/api/employees?client_organization_id={$a->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.full_name', 'A xodimi');
    }

    public function test_deleting_client_organization_keeps_its_employees(): void
    {
        $exam = $this->makeExam();
        $client = $this->client($exam->organization);
        $employee = $this->makeEmployee($exam);
        $employee->update(['client_organization_id' => $client->id]);
        Sanctum::actingAs($this->makeUser('operator', $exam->organization));

        $this->deleteJson("/api/client-organizations/{$client->id}")->assertOk();

        $this->assertNotNull($employee->fresh());
        $this->assertNull($employee->fresh()->client_organization_id);
    }

    public function test_results_certificates_and_report_show_client_organization(): void
    {
        $exam = $this->makeExam();
        $client = $this->client($exam->organization);
        $employee = $this->makeEmployee($exam);
        $employee->update(['client_organization_id' => $client->id]);
        $result = $this->makeResult($exam, 'good', $employee);
        $this->makeCertificate($result);
        Sanctum::actingAs($this->makeUser('operator', $exam->organization));

        $this->getJson("/api/exam-results?periodic_exam_id={$exam->id}")
            ->assertOk()
            ->assertJsonPath('0.employee.client_organization.name', 'Xorazm elektr')
            ->assertJsonPath('0.employee.position.name', $employee->position->name);
        $this->getJson('/api/certificates')
            ->assertOk()
            ->assertJsonPath('data.0.employee.client_organization.name', 'Xorazm elektr');
        $this->getJson('/api/reports/employees')
            ->assertOk()
            ->assertJsonPath('data.0.employee.client_organization.name', 'Xorazm elektr');
    }

    public function test_employee_without_department_does_not_break_views(): void
    {
        $exam = $this->makeExam();
        $employee = $this->makeEmployee($exam);
        $employee->update(['department_id' => null]);
        $this->makeResult($exam, 'good', $employee);

        Sanctum::actingAs($this->makeUser('operator', $exam->organization));
        $this->getJson("/api/employees/{$employee->id}")->assertOk()->assertJsonPath('department', null);
        $this->getJson("/api/employees/{$employee->id}/exam-history")->assertOk();
        $this->getJson('/api/reports/employees')->assertOk()->assertJsonPath('data.0.employee.department', null);

        Sanctum::actingAs($this->makeUser('admin'));
        $this->getJson("/api/organizations/{$exam->organization_id}/employees")->assertOk();
    }
}
