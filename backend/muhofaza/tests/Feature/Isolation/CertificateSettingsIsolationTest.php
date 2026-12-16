<?php

namespace Tests\Feature\Isolation;

use App\Models\CertificateSetting;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class CertificateSettingsIsolationTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private const FULL = [
        'institution_name'      => '"A MARKAZ" MCHJ',
        'commission_chair_name' => 'J. Xasanov',
        'director_name'         => 'A. Bazarova',
        'inspector_name'        => 'M. Yurev',
        'city'                  => 'Urganch sh.',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_certificate_uses_exam_organization_settings(): void
    {
        $orgA = $this->makeOrganization('A');
        $orgB = $this->makeOrganization('B');
        CertificateSetting::forOrganization($orgA->id)->update(['institution_name' => 'A muassasasi', 'city' => 'Urganch sh.']);
        CertificateSetting::forOrganization($orgB->id)->update(['institution_name' => 'B muassasasi', 'city' => 'Xiva sh.']);

        $svc = app(CertificateService::class);
        $certA = $svc->issue($this->makeResult($this->makeExam($orgA)));
        $certB = $svc->issue($this->makeResult($this->makeExam($orgB)));

        $this->assertSame('A muassasasi', $certA->data['institution_name']);
        $this->assertSame('Urganch sh.', $certA->data['city']);
        $this->assertSame('B muassasasi', $certB->data['institution_name']);
        $this->assertSame('Xiva sh.', $certB->data['city']);
    }

    public function test_operator_reads_and_updates_only_own_settings(): void
    {
        $orgA = $this->makeOrganization('A');
        $orgB = $this->makeOrganization('B');
        CertificateSetting::forOrganization($orgB->id)->update(['city' => 'Xiva sh.']);
        Sanctum::actingAs($this->makeUser('operator', $orgA));

        $this->putJson('/api/certificate-settings', ['city' => 'Urganch sh.'])
            ->assertOk()
            ->assertJsonPath('organization_id', $orgA->id)
            ->assertJsonPath('city', 'Urganch sh.');
        $this->getJson('/api/certificate-settings')
            ->assertOk()
            ->assertJsonPath('organization_id', $orgA->id)
            ->assertJsonPath('city', 'Urganch sh.');

        $this->getJson("/api/certificate-settings?organization_id={$orgB->id}")->assertForbidden();
        $this->putJson('/api/certificate-settings', ['organization_id' => $orgB->id, 'city' => 'Buzildi'])->assertForbidden();
        $this->assertSame('Xiva sh.', CertificateSetting::forOrganization($orgB->id)->city);
    }

    public function test_admin_must_choose_organization(): void
    {
        $orgB = $this->makeOrganization('B');
        Sanctum::actingAs($this->makeUser('admin'));

        $this->getJson('/api/certificate-settings')
            ->assertStatus(422)
            ->assertJsonPath('errors.organization_id.0', 'Tashkilotni tanlang');
        $this->putJson('/api/certificate-settings', ['city' => 'X'])
            ->assertStatus(422)
            ->assertJsonPath('errors.organization_id.0', 'Tashkilotni tanlang');

        $this->putJson('/api/certificate-settings', ['organization_id' => $orgB->id] + self::FULL)
            ->assertOk()
            ->assertJsonPath('organization_id', $orgB->id)
            ->assertJsonPath('institution_name', '"A MARKAZ" MCHJ');
        $this->getJson("/api/certificate-settings?organization_id={$orgB->id}")
            ->assertOk()
            ->assertJsonPath('organization_id', $orgB->id)
            ->assertJsonPath('director_name', 'A. Bazarova');
    }

    public function test_new_organization_settings_return_every_field(): void
    {
        $org = $this->makeOrganization('A');
        Sanctum::actingAs($this->makeUser('operator', $org));

        $response = $this->getJson('/api/certificate-settings')->assertOk();
        foreach (['institution_name', 'commission_chair_name', 'director_name', 'inspector_name', 'city'] as $field) {
            $this->assertArrayHasKey($field, $response->json());
        }
    }

    public function test_operator_without_organization_is_forbidden(): void
    {
        $this->makeOrganization('A');
        Sanctum::actingAs($this->makeUser('operator'));

        $this->getJson('/api/certificate-settings')->assertForbidden();
        $this->putJson('/api/certificate-settings', ['city' => 'X'])->assertForbidden();
    }

    public function test_missing_warning_uses_exam_organization(): void
    {
        $orgA = $this->makeOrganization('A');
        $orgB = $this->makeOrganization('B');
        CertificateSetting::forOrganization($orgA->id)->update(self::FULL);

        $svc = app(CertificateService::class);
        $this->assertNotContains("Sertifikat sozlamalari to'ldirilmagan", $svc->missingFieldWarnings($this->makeExam($orgA)));
        $this->assertContains("Sertifikat sozlamalari to'ldirilmagan", $svc->missingFieldWarnings($this->makeExam($orgB)));
    }
}
