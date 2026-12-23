<?php

namespace Tests\Feature\Retakes;

use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\Organization;
use App\Models\PeriodicExam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class RetakeLinkTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private PeriodicExam $exam;

    private ExamResult $failed;

    protected function setUp(): void
    {
        parent::setUp();

        $this->exam = $this->makeExam();
        $this->failed = $this->makeResult($this->exam, 'unsatisfactory');
        Sanctum::actingAs($this->makeUser('operator', Organization::find($this->exam->organization_id)));
    }

    private function link(?ExamResult $result = null)
    {
        return $this->postJson('/api/retakes/'.($result ?? $this->failed)->id.'/session');
    }

    private function retakeRow(): array
    {
        return collect($this->getJson('/api/retakes')->assertOk()->json())->firstWhere('id', $this->failed->id);
    }

    public function test_creates_link_for_failed_result(): void
    {
        $res = $this->link()->assertCreated()
            ->assertJsonPath('retake_of_result_id', $this->failed->id)
            ->assertJsonPath('periodic_exam_id', $this->exam->id)
            ->assertJsonPath('employee_id', $this->failed->employee_id)
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('effective_status', 'pending')
            ->assertJsonPath('duration_minutes', 30);

        $this->assertSame(48, strlen($res->json('token')));
        // O'quvchi /imtihon sahifasida shu ID bilan kiradi
        $this->assertMatchesRegularExpression('/^[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{8}$/', $res->json('access_code'));
        $this->assertSame($res->json('access_code'), $this->retakeRow()['retake_session']['access_code']);
    }

    public function test_returns_existing_active_link(): void
    {
        $first = $this->link()->assertCreated()->json('id');

        $this->link()->assertOk()->assertJsonPath('id', $first);
        $this->assertSame(1, ExamSession::count());
    }

    public function test_creates_new_link_after_previous_expired(): void
    {
        $first = ExamSession::find($this->link()->json('id'));
        $first->update(['status' => 'in_progress', 'started_at' => now()->subMinutes(31)]);

        $second = $this->link()->assertCreated()->json('id');

        $this->assertNotSame($first->id, $second);
        $this->assertSame('expired', $first->fresh()->status);
    }

    public function test_rejects_result_not_requiring_retake(): void
    {
        $passed = $this->makeResult($this->exam, 'good');

        $this->link($passed)->assertStatus(422)
            ->assertJsonPath('message', "Bu natija bo'yicha qayta topshirish talab qilinmaydi");
        $this->assertSame(0, ExamSession::count());
    }

    public function test_rejects_other_organization(): void
    {
        Sanctum::actingAs($this->makeUser('operator', $this->makeOrganization()));

        $this->link()->assertForbidden();
        $this->assertSame(0, ExamSession::count());
    }

    public function test_rejects_when_test_composition_missing(): void
    {
        $this->exam->examType->questionBanks()->detach();

        $this->link()->assertStatus(422)
            ->assertJsonPath('message', 'Bu imtihon turi uchun test tarkibi belgilanmagan. Imtihon turlari sahifasida "Test tarkibi"ni to\'ldiring.');
        $this->assertSame(0, ExamSession::count());
    }

    public function test_index_includes_retake_session_status(): void
    {
        $this->assertNull($this->retakeRow()['retake_session']);

        $session = ExamSession::find($this->link()->json('id'));
        $this->assertSame('pending', $this->retakeRow()['retake_session']['effective_status']);

        $session->update(['status' => 'in_progress', 'started_at' => now()->subMinutes(31)]);
        $this->assertSame('expired', $this->retakeRow()['retake_session']['effective_status']);
    }
}
