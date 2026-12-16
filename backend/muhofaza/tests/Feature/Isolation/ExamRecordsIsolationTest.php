<?php

namespace Tests\Feature\Isolation;

use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\Order;
use App\Models\Organization;
use App\Models\PeriodicExam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ExamRecordsIsolationTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private function order(Organization $org): Order
    {
        return Order::create(['organization_id' => $org->id, 'order_number' => 'N', 'order_date' => '2026-11-01', 'title' => 'Buyruq']);
    }

    public function test_periodic_exam_actions_are_scoped(): void
    {
        $examB = $this->makeExam($this->makeOrganization('B'), ['title' => 'B imtihoni']);
        Sanctum::actingAs($this->makeUser('operator', $this->makeOrganization('A')));

        $this->getJson("/api/periodic-exams/{$examB->id}")->assertForbidden();
        $this->putJson("/api/periodic-exams/{$examB->id}", ['title' => 'X'])->assertForbidden();
        $this->postJson("/api/periodic-exams/{$examB->id}/start")->assertForbidden();
        $this->postJson("/api/periodic-exams/{$examB->id}/complete")->assertForbidden();
        $this->getJson("/api/periodic-exams/{$examB->id}/employees")->assertForbidden();
        $this->deleteJson("/api/periodic-exams/{$examB->id}")->assertForbidden();

        $fresh = PeriodicExam::find($examB->id);
        $this->assertSame(['B imtihoni', 'planned'], [$fresh->title, $fresh->status]);
    }

    public function test_periodic_exam_references_must_be_same_org(): void
    {
        $a = $this->makeOrganization('A');
        $b = $this->makeOrganization('B');
        $examA = $this->makeExam($a);
        $examB = $this->makeExam($b);
        Sanctum::actingAs($this->makeUser('operator', $a));

        $base = ['title' => 'Yangi', 'exam_date' => '2026-12-01', 'frequency_months' => 12];

        $this->postJson('/api/periodic-exams', $base + ['exam_type_id' => $examB->exam_type_id])
            ->assertStatus(422)->assertJsonPath('errors.exam_type_id.0', 'Imtihon turi imtihon tashkilotiga tegishli emas');
        $this->postJson('/api/periodic-exams', $base + ['exam_type_id' => $examA->exam_type_id, 'order_id' => $this->order($b)->id])
            ->assertStatus(422)->assertJsonPath('errors.order_id.0', 'Buyruq imtihon tashkilotiga tegishli emas');
        $this->postJson('/api/periodic-exams', $base + ['exam_type_id' => $examA->exam_type_id, 'organization_id' => $b->id])
            ->assertForbidden();
        $this->postJson('/api/periodic-exams', $base + ['exam_type_id' => $examA->exam_type_id])
            ->assertCreated()->assertJsonPath('organization_id', $a->id);
        $this->putJson("/api/periodic-exams/{$examA->id}", ['exam_type_id' => $examB->exam_type_id])
            ->assertStatus(422)->assertJsonPath('errors.exam_type_id.0', 'Imtihon turi imtihon tashkilotiga tegishli emas');
    }

    public function test_exam_result_actions_are_scoped(): void
    {
        $examB = $this->makeExam($this->makeOrganization('B'));
        $resultB = $this->makeResult($examB, 'good');
        $employeeB = $this->makeEmployee($examB, 'B2');
        Sanctum::actingAs($this->makeUser('operator', $this->makeOrganization('A')));

        $this->getJson("/api/exam-results/{$resultB->id}")->assertForbidden();
        $this->putJson("/api/exam-results/{$resultB->id}", ['grade' => 'excellent'])->assertForbidden();
        $this->postJson('/api/exam-results', ['periodic_exam_id' => $examB->id, 'employee_id' => $employeeB->id, 'grade' => 'good'])
            ->assertForbidden();
        $this->postJson('/api/exam-results/bulk', ['results' => [
            ['periodic_exam_id' => $examB->id, 'employee_id' => $employeeB->id, 'grade' => 'good'],
        ]])->assertForbidden();

        $this->assertSame('good', ExamResult::find($resultB->id)->grade);
        $this->assertSame(1, ExamResult::where('periodic_exam_id', $examB->id)->count());
    }

    public function test_exam_result_employee_and_order_must_belong_to_exam_org(): void
    {
        $a = $this->makeOrganization('A');
        $b = $this->makeOrganization('B');
        $examA = $this->makeExam($a);
        $employeeB = $this->makeEmployee($this->makeExam($b), 'B xodimi');
        Sanctum::actingAs($this->makeUser('operator', $a));

        $this->postJson('/api/exam-results', ['periodic_exam_id' => $examA->id, 'employee_id' => $employeeB->id, 'grade' => 'good'])
            ->assertStatus(422)->assertJsonPath('errors.employee_id.0', 'Xodim imtihon tashkilotiga tegishli emas');
        $this->postJson('/api/exam-results', [
            'periodic_exam_id' => $examA->id, 'employee_id' => $this->makeEmployee($examA)->id, 'grade' => 'good', 'order_id' => $this->order($b)->id,
        ])->assertStatus(422)->assertJsonPath('errors.order_id.0', 'Buyruq imtihon tashkilotiga tegishli emas');
    }

    public function test_retake_and_session_delete_are_scoped(): void
    {
        $examB = $this->makeExam($this->makeOrganization('B'));
        $resultB = $this->makeResult($examB, 'unsatisfactory');
        $sessionB = $this->makeSession($examB, $this->makeEmployee($examB, 'B2'));
        Sanctum::actingAs($this->makeUser('operator', $this->makeOrganization('A')));

        $this->postJson("/api/retakes/{$resultB->id}", ['periodic_exam_id' => $examB->id, 'grade' => 'good'])->assertForbidden();
        $this->deleteJson("/api/exam-sessions/{$sessionB->id}")->assertForbidden();

        $this->assertNotNull(ExamSession::find($sessionB->id));
        $this->assertSame(1, ExamResult::where('periodic_exam_id', $examB->id)->count());
    }
}
