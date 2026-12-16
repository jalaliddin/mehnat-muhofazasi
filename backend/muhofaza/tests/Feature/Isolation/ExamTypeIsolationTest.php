<?php

namespace Tests\Feature\Isolation;

use App\Models\ExamType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ExamTypeIsolationTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    public function test_operator_sees_and_manages_only_own_types(): void
    {
        $a = $this->makeOrganization('A');
        $typeA = $this->makeExam($a, [], ['name' => 'A turi', 'exam_month' => 3])->examType;
        $typeB = $this->makeExam($this->makeOrganization('B'), [], ['name' => 'B turi', 'exam_month' => 3])->examType;
        Sanctum::actingAs($this->makeUser('operator', $a));

        $this->assertSame(['A turi'], collect($this->getJson('/api/exam-types')->assertOk()->json())->pluck('name')->all());
        $this->assertSame(['A turi'], collect($this->getJson('/api/exam-types/by-month?month=3')->assertOk()->json())->pluck('name')->all());
        $this->assertSame(['A turi'], collect($this->getJson('/api/exam-types/calendar')->assertOk()->json('calendar.3.exam_types'))->pluck('name')->all());

        $this->getJson("/api/exam-types/{$typeB->id}")->assertForbidden();
        $this->putJson("/api/exam-types/{$typeB->id}", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/api/exam-types/{$typeB->id}")->assertForbidden();
        $this->assertSame('B turi', ExamType::find($typeB->id)->name);

        $this->postJson('/api/exam-types', ['name' => 'Yangi', 'frequency_months' => 12])
            ->assertCreated()->assertJsonPath('organization_id', $a->id);
        $this->getJson("/api/exam-types/{$typeA->id}")->assertOk();
    }

    public function test_admin_must_choose_org_and_can_filter(): void
    {
        $this->makeExam($this->makeOrganization('A'), [], ['name' => 'A turi']);
        $b = $this->makeOrganization('B');
        $this->makeExam($b, [], ['name' => 'B turi']);
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/exam-types', ['name' => 'Yangi', 'frequency_months' => 12])
            ->assertStatus(422)->assertJsonPath('errors.organization_id.0', 'Tashkilotni tanlang');
        $rows = $this->getJson("/api/exam-types?organization_id={$b->id}")->assertOk()->json();
        $this->assertSame(['B turi'], collect($rows)->pluck('name')->all());
        $this->assertSame("Tashkilot B", $rows[0]['organization']['name']);
        $this->assertCount(2, $this->getJson('/api/exam-types')->json());
    }

    public function test_operator_can_edit_own_composition(): void
    {
        $a = $this->makeOrganization('A');
        $type = $this->makeExam($a)->examType;
        $bank = $this->makeBank(null, 5, 1, $a);
        Sanctum::actingAs($this->makeUser('operator', $a));

        $this->putJson("/api/exam-types/{$type->id}/question-banks", ['banks' => [['question_bank_id' => $bank->id, 'question_count' => 3]]])
            ->assertOk()->assertJsonPath('0.question_count', 3);
    }

    public function test_composition_rejects_other_org_bank(): void
    {
        $a = $this->makeOrganization('A');
        $b = $this->makeOrganization('B');
        $typeA = $this->makeExam($a)->examType;
        $typeB = $this->makeExam($b)->examType;
        $bankB = $this->makeBank(null, 5, 1, $b);

        Sanctum::actingAs($this->makeUser('admin'));
        $this->putJson("/api/exam-types/{$typeA->id}/question-banks", ['banks' => [['question_bank_id' => $bankB->id, 'question_count' => 1]]])
            ->assertStatus(422)->assertJsonPath('errors', ['banks.0.question_bank_id' => ['Baza imtihon turi tashkilotiga tegishli emas']]);

        Sanctum::actingAs($this->makeUser('operator', $a));
        $this->getJson("/api/exam-types/{$typeB->id}/question-banks")->assertForbidden();
        $this->putJson("/api/exam-types/{$typeB->id}/question-banks", ['banks' => []])->assertForbidden();
        $this->assertSame(1, $typeB->fresh()->questionBanks()->count());
    }
}
