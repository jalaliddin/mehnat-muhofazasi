<?php

namespace Tests\Feature\Localization;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class UzbekValidationTest extends TestCase
{
    use RefreshDatabase, CertificateFixtures;

    public function test_login_errors_are_in_uzbek(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.username.0', "Foydalanuvchi nomi maydoni to'ldirilishi shart.")
            ->assertJsonPath('errors.password.0', "Parol maydoni to'ldirilishi shart.");
    }

    public function test_summary_message_tail_is_in_uzbek(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonPath('message', "Foydalanuvchi nomi maydoni to'ldirilishi shart. (yana 1 ta xato)");
    }

    public function test_employee_form_errors_are_in_uzbek(): void
    {
        $org = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('operator', $org));

        $this->postJson('/api/employees', ['full_name' => 'Sinov Xodim'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.position_id.0', "Lavozim maydoni to'ldirilishi shart.");
    }

    public function test_max_length_message_is_in_uzbek(): void
    {
        $org = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('operator', $org));

        $this->postJson('/api/client-organizations', ['name' => str_repeat('a', 300)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Nomi 255 belgidan oshmasligi kerak.');
    }
}
