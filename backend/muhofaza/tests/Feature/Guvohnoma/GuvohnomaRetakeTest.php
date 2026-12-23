<?php

namespace Tests\Feature\Guvohnoma;

use App\Models\Certificate;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\PeriodicExam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

/**
 * Qayta topshirishda shu guruhning amaliy bahosi yangi natijaga o'tadi (spec 5.2).
 */
class GuvohnomaRetakeTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private PeriodicExam $exam;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Exceptions::fake();
        $this->exam = $this->makeGuvohnomaExam();
        Sanctum::actingAs($this->makeUser());
    }

    private function failedResult(string $practical): ExamResult
    {
        $result = $this->makeResult($this->exam, 'unsatisfactory');
        $result->update(['practical_grade' => $practical]);

        return $result;
    }

    private function retakeOnline(ExamResult $failed): TestResponse
    {
        $session = ExamSession::find($this->postJson("/api/retakes/{$failed->id}/session")->assertSuccessful()->json('id'));
        $answers = collect($this->postJson("/api/public/exam-sessions/{$session->token}/start")->assertOk()->json('questions'))
            ->map(fn ($q) => ['exam_session_question_id' => $q['exam_session_question_id'], 'selected_option' => 'A'])
            ->all();

        return $this->postJson("/api/public/exam-sessions/{$session->token}/submit", ['answers' => $answers])->assertOk();
    }

    private function newResult(ExamResult $failed): ExamResult
    {
        return ExamResult::whereKeyNot($failed->id)->sole();
    }

    public function test_online_retake_keeps_unsatisfactory_practical_so_no_guvohnoma(): void
    {
        $failed = $this->failedResult('unsatisfactory');

        $this->retakeOnline($failed)->assertJsonPath('certificate', null);

        $this->assertSame('unsatisfactory', $this->newResult($failed)->practical_grade);
        $this->assertSame(0, Certificate::count());
        Exceptions::assertNothingReported();
    }

    public function test_online_retake_copies_good_practical_into_guvohnoma(): void
    {
        $failed = $this->failedResult('good');

        $this->retakeOnline($failed)->assertJsonPath('certificate.kind', 'guvohnoma');

        $this->assertSame('good', $this->newResult($failed)->practical_grade);
        $this->assertSame('good', Certificate::sole()->data['practical_grade']);
        Exceptions::assertNothingReported();
    }

    public function test_manual_retake_carries_practical_grade(): void
    {
        $failed = $this->failedResult('unsatisfactory');

        $this->postJson("/api/retakes/{$failed->id}", ['periodic_exam_id' => $this->exam->id, 'grade' => 'good'])
            ->assertCreated()
            ->assertJsonPath('practical_grade', 'unsatisfactory');

        $this->assertSame('unsatisfactory', $this->newResult($failed)->practical_grade);
    }

    public function test_manual_retake_in_another_exam_copies_nothing(): void
    {
        $failed = $this->failedResult('good');
        $other = $this->makeGuvohnomaExam($this->exam->organization);

        $this->postJson("/api/retakes/{$failed->id}", ['periodic_exam_id' => $other->id, 'grade' => 'good'])->assertCreated();

        $this->assertNull($this->newResult($failed)->practical_grade);
    }
}
