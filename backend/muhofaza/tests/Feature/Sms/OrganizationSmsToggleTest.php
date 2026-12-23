<?php

namespace Tests\Feature\Sms;

use App\Models\SmsMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class OrganizationSmsToggleTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_admin_enables_sms_for_organization(): void
    {
        $org = $this->makeOrganization('A');
        Sanctum::actingAs($this->makeUser('admin'));

        $this->putJson("/api/organizations/{$org->id}", ['sms_enabled' => true])
            ->assertOk()
            ->assertJsonPath('sms_enabled', true);

        $this->assertTrue($org->fresh()->sms_enabled);
    }

    public function test_new_organization_has_sms_disabled(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/organizations', ['name' => 'Yangi', 'code' => 'NEW-1'])
            ->assertCreated()
            ->assertJsonPath('sms_enabled', false);

        $this->getJson('/api/organizations')
            ->assertOk()
            ->assertJsonPath('0.sms_enabled', false);
    }

    public function test_operator_cannot_toggle_sms(): void
    {
        $org = $this->makeOrganization('A');
        Sanctum::actingAs($this->makeUser('operator', $org));

        $this->putJson("/api/organizations/{$org->id}", ['sms_enabled' => true])->assertForbidden();

        $this->assertFalse($org->fresh()->sms_enabled);
    }

    public function test_sms_message_survives_certificate_deletion(): void
    {
        $exam = $this->makeExam();
        $certificate = $this->makeCertificate($this->makeResult($exam));

        $first = SmsMessage::create([
            'organization_id' => $exam->organization_id,
            'certificate_id'  => $certificate->id,
            'phone'           => '998901234567',
            'text'            => 'Birinchi',
            'status'          => 'failed',
        ]);
        $second = SmsMessage::create([
            'organization_id' => $exam->organization_id,
            'certificate_id'  => $certificate->id,
            'phone'           => '998901234567',
            'text'            => 'Ikkinchi',
            'status'          => 'queued',
        ]);

        $this->assertSame($second->id, $certificate->fresh()->latestSms->id);

        $certificate->delete();

        $this->assertNull($first->fresh()->certificate_id);
        $this->assertNull($second->fresh()->certificate_id);
    }
}
