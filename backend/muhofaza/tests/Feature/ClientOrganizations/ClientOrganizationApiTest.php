<?php

namespace Tests\Feature\ClientOrganizations;

use App\Models\ClientOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ClientOrganizationApiTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    public function test_operator_manages_own_client_organizations(): void
    {
        $org = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('operator', $org));

        $id = $this->postJson('/api/client-organizations', ['name' => 'Xorazm elektr', 'inn' => '301234567', 'phone' => '+998 62 224 00 00'])
            ->assertCreated()
            ->assertJsonPath('organization_id', $org->id)
            ->assertJsonPath('name', 'Xorazm elektr')
            ->json('id');

        $this->getJson('/api/client-organizations')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Xorazm elektr')
            ->assertJsonPath('0.employees_count', 0);

        $this->putJson("/api/client-organizations/{$id}", ['name' => 'Xorazm elektr tarmoqlari'])
            ->assertOk()
            ->assertJsonPath('name', 'Xorazm elektr tarmoqlari');

        $this->deleteJson("/api/client-organizations/{$id}")->assertOk();
        $this->assertDatabaseMissing('client_organizations', ['id' => $id]);
    }

    public function test_operator_cannot_see_or_change_another_organizations_list(): void
    {
        $mine = $this->makeOrganization();
        $other = $this->makeOrganization();
        $foreign = ClientOrganization::create(['organization_id' => $other->id, 'name' => 'Begona']);
        Sanctum::actingAs($this->makeUser('operator', $mine));

        $this->getJson('/api/client-organizations')->assertOk()->assertJsonCount(0);
        $this->getJson("/api/client-organizations?organization_id={$other->id}")->assertOk()->assertJsonCount(0);
        $this->putJson("/api/client-organizations/{$foreign->id}", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/api/client-organizations/{$foreign->id}")->assertForbidden();
        $this->postJson('/api/client-organizations', ['name' => 'X', 'organization_id' => $other->id])->assertForbidden();
        $this->assertDatabaseHas('client_organizations', ['id' => $foreign->id, 'name' => 'Begona']);
    }

    public function test_admin_must_choose_organization_and_can_filter(): void
    {
        $a = $this->makeOrganization();
        $b = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/client-organizations', ['name' => 'Tanlanmagan'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['organization_id' => 'Tashkilotni tanlang']);

        $this->postJson('/api/client-organizations', ['name' => 'A mijozi', 'organization_id' => $a->id])->assertCreated();
        $this->postJson('/api/client-organizations', ['name' => 'B mijozi', 'organization_id' => $b->id])->assertCreated();

        $this->getJson('/api/client-organizations')->assertOk()->assertJsonCount(2);
        $this->getJson("/api/client-organizations?organization_id={$a->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'A mijozi')
            ->assertJsonPath('0.organization.name', $a->name);
    }

    public function test_duplicate_name_is_rejected_within_organization_only(): void
    {
        $a = $this->makeOrganization();
        $b = $this->makeOrganization();
        ClientOrganization::create(['organization_id' => $a->id, 'name' => 'Xorazm elektr']);
        $second = ClientOrganization::create(['organization_id' => $a->id, 'name' => 'Boshqa']);

        Sanctum::actingAs($this->makeUser('operator', $a));
        $this->postJson('/api/client-organizations', ['name' => 'Xorazm elektr'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'Bu nomdagi tashkilot allaqachon bor']);
        $this->putJson("/api/client-organizations/{$second->id}", ['name' => 'Xorazm elektr'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'Bu nomdagi tashkilot allaqachon bor']);
        $this->putJson("/api/client-organizations/{$second->id}", ['name' => 'Boshqa'])->assertOk();

        Sanctum::actingAs($this->makeUser('operator', $b));
        $this->postJson('/api/client-organizations', ['name' => 'Xorazm elektr'])->assertCreated();
    }

    public function test_auditor_is_denied(): void
    {
        $org = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('auditor', $org));

        $this->getJson('/api/client-organizations')->assertForbidden();
        $this->postJson('/api/client-organizations', ['name' => 'X'])->assertForbidden();
    }

    public function test_organization_has_no_type_any_more(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/organizations', ['name' => 'Yangi tashkilot', 'code' => 'NEW-1'])
            ->assertCreated()
            ->assertJsonMissingPath('type');

        $this->postJson('/api/organizations', ['name' => 'Eski mijoz', 'code' => 'OLD-1', 'type' => 'central'])
            ->assertCreated()
            ->assertJsonMissingPath('type');

        $this->getJson('/api/reports/organizations')
            ->assertOk()
            ->assertJsonMissingPath('organizations.0.type');
    }
}
