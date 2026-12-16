<?php

namespace Tests\Feature\Isolation;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Position;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class CoreRecordsIsolationTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    /** @return array<string, int> resurs → B tashkiloti yozuvi ID si */
    private function recordsOf(Organization $org): array
    {
        $exam = $this->makeExam($org);
        $employee = $this->makeEmployee($exam, 'B xodimi');
        $order = Order::create([
            'organization_id' => $org->id, 'order_number' => 'B-1', 'order_date' => '2026-11-01', 'title' => 'B buyrug\'i',
        ]);

        return [
            'employees'   => $employee->id,
            'departments' => $employee->department_id,
            'positions'   => $employee->position_id,
            'orders'      => $order->id,
        ];
    }

    private function payload(string $resource, Organization $org, ?array $refs = null): array
    {
        return match ($resource) {
            'employees'   => ['full_name' => 'Yangi xodim', 'department_id' => $refs['departments'], 'position_id' => $refs['positions'], 'is_active' => true],
            'departments' => ['name' => 'Yangi bo\'lim'],
            'positions'   => ['name' => 'Yangi lavozim'],
            'orders'      => ['order_number' => 'N-1', 'order_date' => '2026-11-02', 'title' => 'Yangi buyruq'],
        };
    }

    public function test_cannot_view_update_delete_other_org_records(): void
    {
        $b = $this->makeOrganization('B');
        $records = $this->recordsOf($b);
        Sanctum::actingAs($this->makeUser('operator', $this->makeOrganization('A')));

        foreach ($records as $resource => $id) {
            $this->getJson("/api/{$resource}/{$id}")->assertForbidden();
            $this->putJson("/api/{$resource}/{$id}", ['name' => 'X', 'full_name' => 'X', 'title' => 'X'])->assertForbidden();
            $this->deleteJson("/api/{$resource}/{$id}")->assertForbidden();
        }
        $this->getJson("/api/employees/{$records['employees']}/exam-history")->assertForbidden();
        $this->getJson("/api/employees/{$records['employees']}/upcoming-exams")->assertForbidden();

        $this->assertSame('B xodimi', Employee::find($records['employees'])->full_name);
        $this->assertNotNull(Order::find($records['orders']));
        $this->assertNotNull(Department::find($records['departments']));
        $this->assertNotNull(Position::find($records['positions']));
    }

    public function test_create_goes_to_own_org_and_rejects_foreign_org(): void
    {
        $a = $this->makeOrganization('A');
        $b = $this->makeOrganization('B');
        $own = $this->recordsOf($a);
        Sanctum::actingAs($this->makeUser('operator', $a));

        foreach (['departments', 'positions', 'orders', 'employees'] as $resource) {
            $this->postJson("/api/{$resource}", $this->payload($resource, $a, $own))
                ->assertCreated()
                ->assertJsonPath('organization_id', $a->id);
            $this->postJson("/api/{$resource}", $this->payload($resource, $a, $own) + ['organization_id' => $b->id])
                ->assertForbidden();
        }
    }

    public function test_cannot_move_record_to_other_org(): void
    {
        $a = $this->makeOrganization('A');
        $b = $this->makeOrganization('B');
        $own = $this->recordsOf($a);
        Sanctum::actingAs($this->makeUser('operator', $a));

        $this->putJson("/api/employees/{$own['employees']}", ['organization_id' => $b->id])->assertForbidden();
        $this->putJson("/api/orders/{$own['orders']}", ['organization_id' => $b->id])->assertForbidden();

        $this->assertSame($a->id, Employee::find($own['employees'])->organization_id);
        $this->assertSame($a->id, Order::find($own['orders'])->organization_id);
    }

    public function test_employee_department_and_position_must_be_same_org(): void
    {
        $a = $this->makeOrganization('A');
        $foreign = $this->recordsOf($this->makeOrganization('B'));
        $own = $this->recordsOf($a);
        Sanctum::actingAs($this->makeUser('operator', $a));

        $this->postJson('/api/employees', ['full_name' => 'X', 'department_id' => $foreign['departments'], 'position_id' => $own['positions']])
            ->assertStatus(422)->assertJsonPath('errors.department_id.0', "Bo'lim xodim tashkilotiga tegishli emas");
        $this->postJson('/api/employees', ['full_name' => 'X', 'department_id' => $own['departments'], 'position_id' => $foreign['positions']])
            ->assertStatus(422)->assertJsonPath('errors.position_id.0', "Lavozim xodim tashkilotiga tegishli emas");
        $this->putJson("/api/employees/{$own['employees']}", ['department_id' => $foreign['departments']])
            ->assertStatus(422)->assertJsonPath('errors.department_id.0', "Bo'lim xodim tashkilotiga tegishli emas");
    }

    public function test_admin_can_manage_any_org(): void
    {
        $b = $this->makeOrganization('B');
        $records = $this->recordsOf($b);
        Sanctum::actingAs($this->makeUser('admin'));

        $this->getJson("/api/employees/{$records['employees']}")->assertOk();
        $this->putJson("/api/departments/{$records['departments']}", ['name' => 'Admin tahriri'])->assertOk();
        $this->postJson('/api/departments', ['name' => 'Tashkilotsiz'])
            ->assertStatus(422)->assertJsonPath('errors.organization_id.0', 'Tashkilotni tanlang');
        $this->postJson('/api/departments', ['name' => 'B uchun', 'organization_id' => $b->id])->assertCreated();
    }
}
