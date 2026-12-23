<?php

namespace Tests\Feature\Registrar;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private function payload(array $extra = []): array
    {
        static $n = 0;
        $n++;

        return array_merge(['name' => 'Qabul', 'username' => "reg_user_{$n}", 'password' => 'secret123'], $extra);
    }

    public function test_operator_sees_only_own_registrars(): void
    {
        $org1 = $this->makeOrganization();
        $org2 = $this->makeOrganization();
        $this->makeUser('admin');
        $operator = $this->makeUser('operator', $org1);
        $own = $this->makeUser('registrar', $org1);
        $this->makeUser('registrar', $org2);
        $this->makeUser('operator', $org2);
        Sanctum::actingAs($operator);

        $ids = collect($this->getJson('/api/users')->assertOk()->json())->pluck('id')->all();

        $this->assertSame([$own->id], $ids);
    }

    public function test_operator_creates_registrar_in_own_org(): void
    {
        $org = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('operator', $org));

        $this->postJson('/api/users', $this->payload())
            ->assertCreated()
            ->assertJsonPath('role', 'registrar')
            ->assertJsonPath('organization_id', $org->id)
            ->assertJsonPath('email', null);
    }

    public function test_operator_cannot_create_other_roles_or_orgs(): void
    {
        $org1 = $this->makeOrganization();
        $org2 = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('operator', $org1));

        $this->postJson('/api/users', $this->payload(['role' => 'operator']))->assertForbidden();
        $this->postJson('/api/users', $this->payload(['organization_id' => $org2->id]))->assertForbidden();
    }

    public function test_operator_cannot_manage_foreign_users(): void
    {
        $org1 = $this->makeOrganization();
        $org2 = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('operator', $org1));
        $foreign = $this->makeUser('registrar', $org2);
        $peer = $this->makeUser('operator', $org1);
        $admin = $this->makeUser('admin');

        $this->putJson("/api/users/{$foreign->id}", ['name' => 'X'])->assertForbidden();
        $this->putJson("/api/users/{$peer->id}", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/api/users/{$admin->id}")->assertForbidden();
        $this->getJson("/api/users/{$foreign->id}")->assertForbidden();
        $this->assertNotNull(User::find($admin->id));
    }

    public function test_operator_cannot_escalate_registrar(): void
    {
        $org1 = $this->makeOrganization();
        $org2 = $this->makeOrganization();
        $registrar = $this->makeUser('registrar', $org1);
        Sanctum::actingAs($this->makeUser('operator', $org1));

        $this->putJson("/api/users/{$registrar->id}", ['role' => 'admin'])->assertForbidden();
        $this->assertContains($this->putJson("/api/users/{$registrar->id}", ['organization_id' => $org2->id])->status(), [403, 422]);

        $registrar->refresh();
        $this->assertSame('registrar', $registrar->role);
        $this->assertSame($org1->id, $registrar->organization_id);
    }

    public function test_operator_without_organization_manages_nobody(): void
    {
        $this->makeUser('registrar', $this->makeOrganization());
        Sanctum::actingAs($this->makeUser('operator'));

        $this->getJson('/api/users')->assertOk()->assertExactJson([]);
        $this->postJson('/api/users', $this->payload())->assertForbidden();

        $orphan = $this->makeUser('registrar');
        $this->getJson("/api/users/{$orphan->id}")->assertForbidden();
        $this->putJson("/api/users/{$orphan->id}", ['name' => 'Hujum'])->assertForbidden();
        $this->deleteJson("/api/users/{$orphan->id}")->assertForbidden();
        $this->assertSame('Registrar', $orphan->fresh()->name);
    }

    public function test_admin_registrar_requires_organization(): void
    {
        $org = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/users', $this->payload(['role' => 'registrar']))
            ->assertStatus(422)->assertJsonValidationErrors('organization_id');
        $this->postJson('/api/users', $this->payload(['role' => 'registrar', 'organization_id' => $org->id]))
            ->assertCreated();
    }

    public function test_deactivation_revokes_tokens(): void
    {
        $org = $this->makeOrganization();
        $registrar = $this->makeUser('registrar', $org);
        $token = $registrar->createToken('t')->plainTextToken;
        Sanctum::actingAs($this->makeUser('operator', $org));

        $this->putJson("/api/users/{$registrar->id}", ['is_active' => false])->assertOk();

        $this->assertSame(0, $registrar->tokens()->count());
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_password_change_revokes_tokens(): void
    {
        $org = $this->makeOrganization();
        $registrar = $this->makeUser('registrar', $org);
        $token = $registrar->createToken('t')->plainTextToken;
        Sanctum::actingAs($this->makeUser('operator', $org));

        $this->putJson("/api/users/{$registrar->id}", ['password' => 'newpass1'])->assertOk();

        $this->assertSame(0, $registrar->tokens()->count());
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_plain_edit_keeps_tokens(): void
    {
        $org = $this->makeOrganization();
        $registrar = $this->makeUser('registrar', $org);
        $token = $registrar->createToken('t')->plainTextToken;
        Sanctum::actingAs($this->makeUser('operator', $org));

        $this->putJson("/api/users/{$registrar->id}", ['name' => 'Yangi ism', 'is_active' => true, 'password' => ''])->assertOk();

        $this->assertSame(1, $registrar->tokens()->count());
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/auth/me')->assertOk();
    }

    public function test_destroy_revokes_tokens(): void
    {
        $org = $this->makeOrganization();
        $registrar = $this->makeUser('registrar', $org);
        $registrar->createToken('t');
        Sanctum::actingAs($this->makeUser('operator', $org));

        $this->deleteJson("/api/users/{$registrar->id}")->assertOk();

        $this->assertSame(0, $registrar->tokens()->count());
    }

    public function test_inactive_user_token_is_rejected_active_works(): void
    {
        $org = $this->makeOrganization();
        $active = $this->makeUser('registrar', $org);
        $inactive = $this->makeUser('registrar', $org);
        $activeToken = $active->createToken('t')->plainTextToken;
        $inactiveToken = $inactive->createToken('t')->plainTextToken;
        $inactive->forceFill(['is_active' => false])->save();

        $this->withHeader('Authorization', "Bearer {$inactiveToken}")->getJson('/api/auth/me')->assertUnauthorized();
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$activeToken}")->getJson('/api/auth/me')->assertOk();
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->putJson("/api/users/{$admin->id}", ['is_active' => false])
            ->assertStatus(422)
            ->assertJsonPath('errors.is_active.0', "O'zingizni faolsizlantira olmaysiz");
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_own_password_change_keeps_current_token(): void
    {
        $admin = $this->makeUser('admin');
        $current = $admin->createToken('cur')->plainTextToken;
        $admin->createToken('other');

        $this->withHeader('Authorization', "Bearer {$current}")
            ->putJson("/api/users/{$admin->id}", ['password' => 'newpass1'])->assertOk();

        $this->assertSame(1, $admin->tokens()->count());
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$current}")->getJson('/api/auth/me')->assertOk();
    }

    public function test_registrar_cannot_manage_users(): void
    {
        Sanctum::actingAs($this->makeUser('registrar', $this->makeOrganization()));

        $this->getJson('/api/users')->assertForbidden();
    }

    public function test_email_optional_but_unique(): void
    {
        Sanctum::actingAs($this->makeUser('operator', $this->makeOrganization()));

        $this->postJson('/api/users', $this->payload())->assertCreated();
        $this->postJson('/api/users', $this->payload())->assertCreated();
        $this->postJson('/api/users', $this->payload(['email' => 'same@example.test']))->assertCreated();
        $this->postJson('/api/users', $this->payload(['email' => 'same@example.test']))
            ->assertStatus(422)->assertJsonValidationErrors('email');
    }
}
