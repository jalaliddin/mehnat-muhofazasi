<?php

namespace Tests\Feature\Registrar;

use App\Models\Position;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class RegistrarAccessTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private const DENIED = "Ro'yxatdan o'tkazuvchi faqat o'quvchilarni ro'yxatga oladi";

    public function test_registrar_registers_employee_in_own_org(): void
    {
        $exam = $this->makeExam();
        $position = Position::create(['organization_id' => $exam->organization_id, 'name' => 'Usta']);
        Sanctum::actingAs($this->makeUser('registrar', $exam->organization));

        $this->postJson('/api/employees', ['full_name' => 'Yangi O‘quvchi', 'position_id' => $position->id])
            ->assertCreated()
            ->assertJsonPath('organization_id', $exam->organization_id);
    }

    public function test_registrar_lists_and_updates_only_own_org(): void
    {
        $own = $this->makeEmployee($this->makeExam());
        $other = $this->makeEmployee($this->makeExam());
        Sanctum::actingAs($this->makeUser('registrar', $own->organization));

        $ids = collect($this->getJson('/api/employees')->assertOk()->json())->pluck('id');
        $this->assertTrue($ids->contains($own->id));
        $this->assertFalse($ids->contains($other->id));

        $this->putJson("/api/employees/{$own->id}", ['full_name' => 'Yangilangan'])->assertOk();
        $this->putJson("/api/employees/{$other->id}", ['full_name' => 'Hujum'])->assertForbidden();
    }

    public function test_registrar_adds_position_and_client_organization(): void
    {
        $org = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('registrar', $org));

        $this->postJson('/api/positions', ['name' => 'Yangi lavozim'])
            ->assertCreated()->assertJsonPath('organization_id', $org->id);
        $this->postJson('/api/client-organizations', ['name' => 'Yangi mijoz'])
            ->assertCreated()->assertJsonPath('organization_id', $org->id);
    }

    public function test_registrar_reads_reference_lists(): void
    {
        Sanctum::actingAs($this->makeUser('registrar', $this->makeOrganization()));

        foreach (['/api/departments', '/api/positions', '/api/client-organizations'] as $url) {
            $this->getJson($url)->assertOk();
        }
    }

    public function test_registrar_cannot_write_into_other_organization(): void
    {
        $other = $this->makeOrganization();
        $own = $this->makeOrganization();
        $position = Position::create(['organization_id' => $own->id, 'name' => 'Usta']);
        Sanctum::actingAs($this->makeUser('registrar', $own));

        $this->postJson('/api/employees', ['organization_id' => $other->id, 'full_name' => 'X', 'position_id' => $position->id])->assertForbidden();
        $this->postJson('/api/positions', ['organization_id' => $other->id, 'name' => 'X'])->assertForbidden();
        $this->postJson('/api/client-organizations', ['organization_id' => $other->id, 'name' => 'X'])->assertForbidden();
    }

    public function test_registrar_is_denied_everything_else(): void
    {
        $exam = $this->makeExam();
        $employee = $this->makeEmployee($exam);
        $org = $employee->organization;
        $client = \App\Models\ClientOrganization::create(['organization_id' => $org->id, 'name' => 'Mijoz']);
        $session = $this->makeSession($exam, $employee);
        Sanctum::actingAs($this->makeUser('registrar', $org));
        $id = $employee->id;

        $calls = [
            ['getJson', "/api/employees/{$id}"],
            ['getJson', "/api/employees/{$id}/exam-history"],
            ['getJson', '/api/dashboard/stats'],
            ['getJson', '/api/periodic-exams'],
            ['getJson', '/api/certificates'],
            ['getJson', '/api/users'],
            ['getJson', '/api/notifications/unread-count'],
            ['getJson', '/api/monitoring/active'],
            ['getJson', "/api/monitoring/sessions/{$session->id}/snapshots/1"],
            ['getJson', "/api/monitoring/sessions/{$session->id}/employee-photo"],
            ['postJson', "/api/exam-sessions/{$session->id}/proctoring"],
            ['getJson', '/api/organizations'],
            ['deleteJson', "/api/employees/{$id}"],
            ['putJson', "/api/positions/{$employee->position_id}"],
            ['deleteJson', "/api/client-organizations/{$client->id}"],
            ['postJson', '/api/departments'],
        ];

        foreach ($calls as [$method, $url]) {
            $this->{$method}($url)
                ->assertForbidden()
                ->assertJsonPath('message', self::DENIED);
        }
    }

    public function test_registrar_without_organization_sees_nothing(): void
    {
        $this->makeEmployee($this->makeExam());
        $position = Position::create(['organization_id' => $this->makeOrganization()->id, 'name' => 'Usta']);
        Sanctum::actingAs($this->makeUser('registrar'));

        $this->getJson('/api/employees')->assertOk()->assertExactJson([]);
        $this->postJson('/api/employees', ['full_name' => 'X', 'position_id' => $position->id])->assertForbidden();
    }

    public function test_auditor_and_operator_unaffected(): void
    {
        $employee = $this->makeEmployee($this->makeExam());

        Sanctum::actingAs($this->makeUser('auditor'));
        $this->getJson('/api/employees')->assertForbidden()
            ->assertJsonPath('message', "Auditor faqat Monitoring bo'limini ko'radi");

        Sanctum::actingAs($this->makeUser('operator', $employee->organization));
        $this->deleteJson("/api/employees/{$employee->id}")->assertOk();
    }
}
