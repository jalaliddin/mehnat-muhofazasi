<?php

namespace Tests\Feature\Isolation;

use App\Models\Department;
use App\Models\Employee;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Position;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

/**
 * Yakuniy ko'rib chiqishda topilgan tashkilotlararo bo'shliqlar.
 */
class ReviewFixesTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private function order(Organization $org): Order
    {
        return Order::create(['organization_id' => $org->id, 'order_number' => 'B-'.$org->id, 'title' => 'Buyruq', 'order_date' => now()->toDateString()]);
    }

    public function test_generate_rejects_other_org_employees(): void
    {
        $exam = $this->makeExam($this->makeOrganization('A'));
        $bank = $this->makeBank(null, 2, 1, $exam->organization);
        $exam->examType->questionBanks()->attach($bank->id, ['question_count' => 1]);
        $other = $this->makeExam($this->makeOrganization('B'));
        $foreign = $this->makeEmployee($other, 'Begona Xodim');
        Sanctum::actingAs($this->makeUser('operator', $exam->organization));

        $this->postJson('/api/exam-sessions/generate', ['periodic_exam_id' => $exam->id, 'employee_ids' => [$foreign->id]])
            ->assertStatus(422)
            ->assertJsonPath('errors.employee_ids.0', 'Xodim imtihon tashkilotiga tegishli emas')
            ->assertJsonMissing(['full_name' => 'Begona Xodim']);
        $this->assertSame(0, ExamSession::count());
    }

    public function test_retake_rejects_other_org_order(): void
    {
        $exam = $this->makeExam($this->makeOrganization('A'));
        $failed = $this->makeResult($exam, 'unsatisfactory');
        $foreignOrder = $this->order($this->makeOrganization('B'));
        Sanctum::actingAs($this->makeUser('operator', $exam->organization));

        $this->postJson("/api/retakes/{$failed->id}", ['periodic_exam_id' => $exam->id, 'grade' => 'good', 'order_id' => $foreignOrder->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.order_id.0', 'Buyruq imtihon tashkilotiga tegishli emas');
        $this->assertSame(1, ExamResult::count());
    }

    public function test_admin_cannot_move_records_to_another_organization(): void
    {
        $a = $this->makeOrganization('A');
        $b = $this->makeOrganization('B');
        $exam = $this->makeExam($a);
        $employee = $this->makeEmployee($exam);
        $department = Department::find($employee->department_id);
        $position = Position::find($employee->position_id);
        $order = $this->order($a);
        Sanctum::actingAs($this->makeUser('admin'));

        $message = "Tashkilotni o'zgartirib bo'lmaydi";
        $this->putJson("/api/departments/{$department->id}", ['organization_id' => $b->id, 'name' => 'X'])
            ->assertStatus(422)->assertJsonPath('errors.organization_id.0', $message);
        $this->putJson("/api/positions/{$position->id}", ['organization_id' => $b->id, 'name' => 'X'])
            ->assertStatus(422)->assertJsonPath('errors.organization_id.0', $message);
        $this->putJson("/api/orders/{$order->id}", ['organization_id' => $b->id, 'title' => 'X'])
            ->assertStatus(422)->assertJsonPath('errors.organization_id.0', $message);
        $this->putJson("/api/periodic-exams/{$exam->id}", ['organization_id' => $b->id])
            ->assertStatus(422)->assertJsonPath('errors.organization_id.0', $message);
        $this->putJson("/api/employees/{$employee->id}", ['organization_id' => $b->id])
            ->assertStatus(422)->assertJsonPath('errors.organization_id.0', $message);

        foreach ([$department, $position, $order, $exam, $employee] as $record) {
            $this->assertSame($a->id, $record->fresh()->organization_id);
        }

        // Tahrir shaklidan o'sha tashkilot qayta yuborilsa — muammo yo'q.
        $this->putJson("/api/departments/{$department->id}", ['organization_id' => $a->id, 'name' => 'Yangi nom'])->assertOk();
        $this->putJson("/api/employees/{$employee->id}", ['organization_id' => $a->id, 'phone' => '+998901234567'])->assertOk();
    }
}
