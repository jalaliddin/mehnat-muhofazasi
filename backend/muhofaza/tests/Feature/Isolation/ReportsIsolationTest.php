<?php

namespace Tests\Feature\Isolation;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ReportsIsolationTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    public function test_organizations_report_shows_only_own_org_for_operator(): void
    {
        $a = $this->makeOrganization('A');
        $this->makeOrganization('B');

        Sanctum::actingAs($this->makeUser('operator', $a));
        $this->assertSame([$a->id], collect($this->getJson('/api/reports/organizations')->assertOk()->json('organizations'))->pluck('id')->all());

        Sanctum::actingAs($this->makeUser('admin'));
        $this->assertCount(2, $this->getJson('/api/reports/organizations')->assertOk()->json('organizations'));
    }

    public function test_annual_plan_lists_only_own_exam_types(): void
    {
        $a = $this->makeOrganization('A');
        $b = $this->makeOrganization('B');
        $year = now()->year;
        $this->makeExam($a, ['exam_date' => "{$year}-03-10"], ['name' => 'A turi', 'exam_month' => 3]);
        $this->makeExam($b, ['exam_date' => "{$year}-03-12"], ['name' => 'B turi', 'exam_month' => 3]);

        Sanctum::actingAs($this->makeUser('operator', $a));
        $march = $this->getJson("/api/reports/annual-plan?year={$year}")->assertOk()->json('months.2');
        $this->assertSame(['A turi'], collect($march['planned_types'])->pluck('name')->all());
        $this->assertSame(1, $march['planned']);

        Sanctum::actingAs($this->makeUser('admin'));
        $march = $this->getJson("/api/reports/annual-plan?year={$year}&organization_id={$b->id}")->assertOk()->json('months.2');
        $this->assertSame(['B turi'], collect($march['planned_types'])->pluck('name')->all());

        $march = $this->getJson("/api/reports/annual-plan?year={$year}")->assertOk()->json('months.2');
        $this->assertSame(2, $march['planned']);
    }
}
