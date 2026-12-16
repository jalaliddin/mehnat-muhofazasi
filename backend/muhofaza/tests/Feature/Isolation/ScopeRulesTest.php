<?php

namespace Tests\Feature\Isolation;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ScopeRulesTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private function twoOrgs(): array
    {
        $a = $this->makeOrganization('A');
        $b = $this->makeOrganization('B');
        foreach ([$a, $b] as $org) {
            $exam = $this->makeExam($org);
            $this->makeResult($exam, 'unsatisfactory', $this->makeEmployee($exam));
        }

        return [$a, $b];
    }

    public function test_operator_list_filter_cannot_widen_scope(): void
    {
        [$a, $b] = $this->twoOrgs();
        Sanctum::actingAs($this->makeUser('operator', $a));

        $this->getJson("/api/employees?organization_id={$b->id}")->assertOk()->assertExactJson([]);
        $this->getJson("/api/periodic-exams?organization_id={$b->id}")->assertOk()->assertExactJson([]);
    }

    public function test_operator_without_organization_sees_nothing(): void
    {
        $this->twoOrgs();
        Sanctum::actingAs($this->makeUser('operator'));

        $this->getJson('/api/employees')->assertOk()->assertExactJson([]);
        $this->getJson('/api/periodic-exams')->assertOk()->assertExactJson([]);
        $this->getJson('/api/exam-results')->assertOk()->assertExactJson([]);
        $this->getJson('/api/dashboard/stats')->assertOk()
            ->assertJsonPath('total_employees', 0)
            ->assertJsonPath('unsatisfactory_results', 0);
        $this->getJson('/api/reports/organizations')->assertOk()->assertJsonCount(0, 'organizations');
    }

    public function test_admin_sees_all(): void
    {
        $this->twoOrgs();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->getJson('/api/employees')->assertOk()->assertJsonCount(2);
    }
}
