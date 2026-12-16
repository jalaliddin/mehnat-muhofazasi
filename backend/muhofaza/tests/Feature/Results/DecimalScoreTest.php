<?php

namespace Tests\Feature\Results;

use App\Models\ExamResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class DecimalScoreTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    public function test_store_and_update_accept_decimal_scores(): void
    {
        $exam = $this->makeExam();
        $employee = $this->makeEmployee($exam);
        Sanctum::actingAs($this->makeUser('admin'));

        $id = $this->postJson('/api/exam-results', [
            'periodic_exam_id' => $exam->id, 'employee_id' => $employee->id, 'grade' => 'good', 'score' => 3.8,
        ])->assertCreated()->assertJsonPath('score', 3.8)->json('id');

        $this->putJson("/api/exam-results/{$id}", ['grade' => 'excellent', 'score' => 4.55])
            ->assertOk()
            ->assertJsonPath('score', 4.55);

        $this->assertSame(4.55, ExamResult::find($id)->score);
    }

    public function test_bulk_and_retake_accept_decimal_scores(): void
    {
        $exam = $this->makeExam();
        $employee = $this->makeEmployee($exam);
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/exam-results/bulk', ['results' => [
            ['periodic_exam_id' => $exam->id, 'employee_id' => $employee->id, 'grade' => 'unsatisfactory', 'score' => 2.5],
        ]])->assertCreated()->assertJsonPath('0.score', 2.5);

        $failed = ExamResult::where('employee_id', $employee->id)->firstOrFail();
        $this->postJson("/api/retakes/{$failed->id}", ['periodic_exam_id' => $exam->id, 'grade' => 'good', 'score' => 4.5])
            ->assertSuccessful()
            ->assertJsonPath('score', 4.5);
    }

    public function test_score_still_rejects_out_of_range(): void
    {
        $exam = $this->makeExam();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/exam-results', [
            'periodic_exam_id' => $exam->id, 'employee_id' => $this->makeEmployee($exam)->id, 'grade' => 'good', 'score' => 100.5,
        ])->assertStatus(422)->assertJsonValidationErrors('score');
    }

    public function test_online_test_stores_exact_percent(): void
    {
        Storage::fake('local');
        $exam = $this->makeExam();
        $exam->examType->questionBanks()->detach();
        $exam->examType->questionBanks()->attach($this->makeBank(null, 3)->id, ['question_count' => 3]);
        $session = $this->makeSession($exam->fresh(), $this->makeEmployee($exam));
        $ids = collect($this->postJson("/api/public/exam-sessions/{$session->token}/start")->assertOk()->json('questions'))
            ->pluck('exam_session_question_id')->all();

        $this->postJson("/api/public/exam-sessions/{$session->token}/submit", ['answers' => [
            ['exam_session_question_id' => $ids[0], 'selected_option' => 'A'],
            ['exam_session_question_id' => $ids[1], 'selected_option' => 'A'],
            ['exam_session_question_id' => $ids[2], 'selected_option' => 'B'],
        ]])->assertOk();

        $this->assertSame(66.67, ExamResult::where('employee_id', $session->employee_id)->value('score') + 0.0);
    }
}
