<?php

namespace Tests\Feature\Proctoring;

use App\Models\ExamSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ExamAccessTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private const NOT_FOUND = "ID topilmadi. Tekshirib, qayta yozing";
    private const TOO_MANY = "Ko'p marta noto'g'ri yozildi. 1 daqiqadan keyin urinib ko'ring";

    private static function tooMany(int $minutes): string
    {
        return "Ko'p marta noto'g'ri yozildi. {$minutes} daqiqadan keyin urinib ko'ring";
    }

    private function newSession(): ExamSession
    {
        $exam = $this->makeExam();

        return $this->makeSession($exam, $this->makeEmployee($exam))->fresh();
    }

    private function enter(string $code, string $device = 'dev-a')
    {
        return $this->postJson('/api/public/exam-access', ['code' => $code], ['X-Device-Id' => $device]);
    }

    public function test_valid_code_returns_token(): void
    {
        $session = $this->newSession();
        $c = $session->access_code;
        $input = strtolower(substr($c, 0, 4)).'-'.strtolower(substr($c, 4));

        $this->enter($input)->assertOk()->assertJson(['token' => $session->token]);
    }

    public function test_completed_session_still_returns_token(): void
    {
        $session = $this->newSession();
        $session->update(['status' => 'completed']);

        $this->enter($session->access_code)->assertOk()->assertJson(['token' => $session->token]);
    }

    public function test_missing_code_returns_422(): void
    {
        $this->postJson('/api/public/exam-access', [], ['X-Device-Id' => 'dev-a'])
            ->assertStatus(422)->assertJsonValidationErrors('code');
    }

    public function test_unknown_code_returns_404(): void
    {
        $this->enter('ZZZZZZZZ')->assertNotFound()->assertJson(['message' => self::NOT_FOUND]);
    }

    public function test_five_failures_from_same_browser_are_limited(): void
    {
        $session = $this->newSession();

        for ($i = 0; $i < 5; $i++) {
            $this->enter('ZZZZZZZZ', 'dev-a')->assertNotFound();
        }

        $this->enter($session->access_code, 'dev-a')
            ->assertStatus(429)->assertJson(['message' => self::TOO_MANY]);
        $this->enter($session->access_code, 'dev-b')->assertOk();
    }

    public function test_successful_attempts_are_not_counted(): void
    {
        $session = $this->newSession();

        for ($i = 0; $i < 10; $i++) {
            $this->enter($session->access_code, 'dev-a')->assertOk();
        }
    }

    public function test_ip_limit_counts_failures_across_browsers(): void
    {
        $session = $this->newSession();

        config(['proctoring.access_ip_limit' => 3]);
        $this->freezeTime();

        for ($i = 0; $i < 3; $i++) {
            $this->enter('ZZZZZZZZ', "dev-$i")->assertNotFound();
        }

        $this->enter($session->access_code, 'dev-new')
            ->assertStatus(429)->assertJson(['message' => self::tooMany(10)]);

        $this->travel(541)->seconds();
        $this->enter($session->access_code, 'dev-new')
            ->assertStatus(429)->assertJson(['message' => self::tooMany(1)]);

        $this->travel(60)->seconds();
        $this->enter($session->access_code, 'dev-new')->assertOk();
    }

    public function test_default_ip_limit_is_200(): void
    {
        $this->assertSame(200, config('proctoring.access_ip_limit'));
    }

    public function test_browser_limit_expires_after_a_minute(): void
    {
        $session = $this->newSession();

        for ($i = 0; $i < 5; $i++) {
            $this->enter('ZZZZZZZZ', 'dev-a')->assertNotFound();
        }
        $this->enter($session->access_code, 'dev-a')->assertStatus(429);

        $this->travel(61)->seconds();

        $this->enter($session->access_code, 'dev-a')->assertOk();
    }
}
