<?php

namespace Tests\Feature\Leads;

use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class LeadApiTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private const VALID = [
        'organization_name' => '"Qurilish Servis" MCHJ',
        'contact_name'      => 'Anvar Karimov',
        'phone'             => '+998 90 123-45-67',
        'email'             => 'anvar@example.uz',
        'trainees_count'    => 40,
        'message'           => 'Har chorakda 40 nafar o‘quvchi',
        'locale'            => 'ru',
    ];

    public function test_public_can_submit_lead(): void
    {
        $this->postJson('/api/public/leads', self::VALID)->assertCreated()->assertJsonPath('ok', true);

        $lead = Lead::sole();
        $this->assertSame('"Qurilish Servis" MCHJ', $lead->organization_name);
        $this->assertSame('+998 90 123-45-67', $lead->phone);
        $this->assertSame(40, $lead->trainees_count);
        $this->assertSame('ru', $lead->locale);
        $this->assertSame('new', $lead->status);
    }

    public function test_validation_errors_in_uzbek(): void
    {
        $this->postJson('/api/public/leads', [])
            ->assertStatus(422)
            ->assertJsonPath('errors.organization_name.0', 'Tashkilot nomini kiriting')
            ->assertJsonPath('errors.contact_name.0', 'Ismingizni kiriting')
            ->assertJsonPath('errors.phone.0', 'Telefon raqamini kiriting');

        $this->postJson('/api/public/leads', ['phone' => 'abc'] + self::VALID)
            ->assertStatus(422)
            ->assertJsonPath('errors.phone.0', "Telefon raqami noto'g'ri");

        $this->assertSame(0, Lead::count());
    }

    public function test_honeypot_is_accepted_but_not_saved(): void
    {
        $this->postJson('/api/public/leads', ['website' => 'http://spam.example'] + self::VALID)
            ->assertCreated()
            ->assertJsonPath('ok', true);

        $this->assertSame(0, Lead::count());
    }

    public function test_admin_lists_and_updates_leads(): void
    {
        $this->postJson('/api/public/leads', self::VALID)->assertCreated();
        $this->postJson('/api/public/leads', ['organization_name' => 'Ikkinchi'] + self::VALID)->assertCreated();
        $first = Lead::orderBy('id')->first();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->getJson('/api/leads')
            ->assertOk()
            ->assertJsonPath('new_count', 2)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.organization_name', 'Ikkinchi');

        $this->putJson("/api/leads/{$first->id}", ['status' => 'contacted', 'note' => 'Qo‘ng‘iroq qilindi'])
            ->assertOk()
            ->assertJsonPath('status', 'contacted')
            ->assertJsonPath('note', 'Qo‘ng‘iroq qilindi');
        $this->putJson("/api/leads/{$first->id}", ['status' => 'lost'])->assertStatus(422);

        $this->getJson('/api/leads?status=new')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('new_count', 1);
    }

    public function test_operator_and_auditor_cannot_see_leads(): void
    {
        $this->postJson('/api/public/leads', self::VALID)->assertCreated();
        $lead = Lead::sole();
        $org = $this->makeOrganization();

        foreach ([$this->makeUser('operator', $org), $this->makeUser('auditor')] as $user) {
            Sanctum::actingAs($user);
            $this->getJson('/api/leads')->assertForbidden();
            $this->putJson("/api/leads/{$lead->id}", ['status' => 'closed'])->assertForbidden();
        }
        $this->assertSame('new', $lead->fresh()->status);
    }
}
