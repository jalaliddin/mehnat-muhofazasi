<?php

namespace Tests\Feature\Isolation;

use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class CertificateNumberScopeTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_same_number_allowed_in_different_organizations(): void
    {
        $svc = app(CertificateService::class);
        $a = $svc->issue($this->makeResult($this->makeExam($this->makeOrganization('A'))));
        $b = $svc->issue($this->makeResult($this->makeExam($this->makeOrganization('B'))));
        Sanctum::actingAs($this->makeUser('admin'));

        $this->putJson("/api/certificates/{$a->id}/number", ['number' => '0451'])->assertOk()->assertJsonPath('number', '0451');
        $this->putJson("/api/certificates/{$b->id}/number", ['number' => '0451'])->assertOk()->assertJsonPath('number', '0451');
    }

    public function test_duplicate_number_rejected_within_organization(): void
    {
        $exam = $this->makeExam($this->makeOrganization('A'));
        $svc = app(CertificateService::class);
        $first = $svc->issue($this->makeResult($exam));
        $second = $svc->issue($this->makeResult($exam));
        Sanctum::actingAs($this->makeUser('admin'));

        $this->putJson("/api/certificates/{$first->id}/number", ['number' => '0451'])->assertOk();
        $this->putJson("/api/certificates/{$second->id}/number", ['number' => '0451'])
            ->assertStatus(422)
            ->assertJsonPath('errors.number.0', 'Bu raqam boshqa sertifikatga berilgan');
        $this->assertNull($second->fresh()->number);
    }

    public function test_bulk_numbers_ignore_other_organizations(): void
    {
        $orgA = $this->makeOrganization('A');
        $this->issueNumbered($this->makeResult($this->makeExam($this->makeOrganization('B'))), '0451');
        $a1 = app(CertificateService::class)->issue($this->makeResult($this->makeExam($orgA)));
        Sanctum::actingAs($this->makeUser('operator', $orgA));

        $this->putJson('/api/certificates/numbers', ['items' => [['id' => $a1->id, 'number' => '0451']]])->assertOk();
        $this->assertSame('0451', $a1->fresh()->number);
    }

    public function test_bulk_numbers_still_reject_duplicate_within_organization(): void
    {
        $orgA = $this->makeOrganization('A');
        $exam = $this->makeExam($orgA);
        $this->issueNumbered($this->makeResult($exam), '0451');
        $a2 = app(CertificateService::class)->issue($this->makeResult($exam));
        Sanctum::actingAs($this->makeUser('operator', $orgA));

        $this->putJson('/api/certificates/numbers', ['items' => [['id' => $a2->id, 'number' => '0451']]])
            ->assertStatus(422)
            ->assertJsonPath('errors', ['items.0.number' => ['Bu raqam boshqa sertifikatga berilgan']]);
    }

    public function test_issued_certificate_carries_exam_organization(): void
    {
        $org = $this->makeOrganization('A');
        $cert = app(CertificateService::class)->issue($this->makeResult($this->makeExam($org)));

        $this->assertSame($org->id, $cert->fresh()->organization_id);
    }
}
