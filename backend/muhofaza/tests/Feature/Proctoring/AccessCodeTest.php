<?php

namespace Tests\Feature\Proctoring;

use App\Models\ExamSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class AccessCodeTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private const PATTERN = '/^[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{8}$/';

    public function test_new_session_gets_access_code(): void
    {
        $exam = $this->makeExam();
        $session = $this->makeSession($exam, $this->makeEmployee($exam));

        $this->assertMatchesRegularExpression(self::PATTERN, $session->fresh()->access_code);
    }

    public function test_generate_returns_unique_access_codes(): void
    {
        $exam = $this->makeExam();
        $ids = collect(['Bir', 'Ikki', 'Uch'])->map(fn ($name) => $this->makeEmployee($exam, $name)->id)->all();
        Sanctum::actingAs($this->makeUser('admin'));

        $response = $this->postJson('/api/exam-sessions/generate', ['periodic_exam_id' => $exam->id, 'employee_ids' => $ids])->assertOk();
        $codes = collect($response->json())->pluck('access_code');

        $this->assertCount(3, $codes);
        $codes->each(fn ($c) => $this->assertMatchesRegularExpression(self::PATTERN, $c));
        $this->assertCount(3, $codes->unique());

        $list = $this->getJson('/api/exam-sessions?periodic_exam_id='.$exam->id)->assertOk();
        $this->assertEqualsCanonicalizing($codes->all(), collect($list->json())->pluck('access_code')->all());
    }

    public function test_normalize_access_code(): void
    {
        $this->assertSame('K7M4QP2X', ExamSession::normalizeAccessCode(' k7m4-qp2x '));
    }
}
