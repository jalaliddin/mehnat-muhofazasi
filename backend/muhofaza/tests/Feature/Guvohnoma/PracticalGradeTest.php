<?php

namespace Tests\Feature\Guvohnoma;

use App\Models\Certificate;
use App\Models\ExamSession;
use App\Services\CertificatePdf;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class PracticalGradeTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        // syncForResult xatoni yutib yuboradi — testlar uni shu orqali sezadi.
        Exceptions::fake();
    }

    private function takeTest(ExamSession $session, bool $allCorrect): TestResponse
    {
        $questions = $this->postJson("/api/public/exam-sessions/{$session->token}/start")->assertOk()->json('questions');
        $answers = collect($questions)->map(fn ($q) => [
            'exam_session_question_id' => $q['exam_session_question_id'],
            'selected_option'          => $allCorrect ? 'A' : 'B',
        ])->all();

        return $this->postJson("/api/public/exam-sessions/{$session->token}/submit", ['answers' => $answers]);
    }

    public function test_practical_grade_saved_and_validated(): void
    {
        $exam = $this->makeGuvohnomaExam();
        $result = $this->makeResult($exam, 'good');
        Sanctum::actingAs($this->makeUser());

        $this->putJson("/api/exam-results/{$result->id}", ['practical_grade' => 'good'])
            ->assertOk()
            ->assertJsonPath('practical_grade', 'good')
            ->assertJsonPath('warning', null);
        $this->assertSame('good', $result->fresh()->practical_grade);
        $this->getJson("/api/exam-results?periodic_exam_id={$exam->id}")
            ->assertOk()
            ->assertJsonPath('0.practical_grade', 'good');

        $this->putJson("/api/exam-results/{$result->id}", ['practical_grade' => 'bad'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('practical_grade');
        $this->assertSame('good', $result->fresh()->practical_grade);

        $this->putJson("/api/exam-results/{$result->id}", ['practical_grade' => null])->assertOk();
        $this->assertNull($result->fresh()->practical_grade);

        $employee = $this->makeEmployee($exam);
        $row = ['periodic_exam_id' => $exam->id, 'employee_id' => $employee->id, 'grade' => 'good', 'practical_grade' => 'bad'];
        $this->postJson('/api/exam-results', $row)->assertStatus(422)->assertJsonValidationErrors('practical_grade');
        $this->postJson('/api/exam-results/bulk', ['results' => [$row]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('results.0.practical_grade');

        $row['practical_grade'] = 'satisfactory';
        $this->postJson('/api/exam-results', $row)->assertCreated()->assertJsonPath('practical_grade', 'satisfactory');
        Exceptions::assertNothingReported();
    }

    public function test_unsatisfactory_practical_deletes_unsigned_guvohnoma(): void
    {
        $result = $this->makeResult($this->makeGuvohnomaExam(), 'good');
        $certificate = $this->issueNumbered($result);
        $pdf = $certificate->generated_path;
        Storage::disk('local')->assertExists($pdf);
        Sanctum::actingAs($this->makeUser());

        $this->putJson("/api/exam-results/{$result->id}", ['practical_grade' => 'unsatisfactory'])
            ->assertOk()
            ->assertJsonPath('practical_grade', 'unsatisfactory')
            ->assertJsonPath('warning', null);

        $this->assertNull(Certificate::find($certificate->id));
        Storage::disk('local')->assertMissing($pdf);
        Exceptions::assertNothingReported();
    }

    public function test_unsatisfactory_practical_keeps_signed_guvohnoma(): void
    {
        $result = $this->makeResult($this->makeGuvohnomaExam(), 'good');
        $certificate = $this->issueNumbered($result);
        $certificate->update(['signed_path' => 'certificates/signed/x.pdf']);
        Sanctum::actingAs($this->makeUser());

        $this->putJson("/api/exam-results/{$result->id}", ['practical_grade' => 'unsatisfactory'])
            ->assertOk()
            ->assertJsonPath('warning', "Imzolangan guvohnoma bor — kerak bo'lsa qo'lda o'chiring");

        $this->assertNotNull($certificate->fresh());
        $this->assertSame('unsatisfactory', $result->fresh()->practical_grade);
        Exceptions::assertNothingReported();
    }

    public function test_practical_grade_change_refreshes_data(): void
    {
        $result = $this->makeResult($this->makeGuvohnomaExam(), 'good');
        $certificate = $this->issueNumbered($result);
        Storage::disk('local')->delete($certificate->generated_path);
        Sanctum::actingAs($this->makeUser());

        $this->putJson("/api/exam-results/{$result->id}", ['practical_grade' => 'excellent'])->assertOk();

        $fresh = $certificate->fresh();
        $this->assertSame('excellent', $fresh->data['practical_grade']);
        Storage::disk('local')->assertExists($fresh->generated_path);
        Exceptions::assertNothingReported();
    }

    public function test_certificate_groups_ignore_practical_grade(): void
    {
        $result = $this->makeResult($this->makeExam(), 'good');
        $certificate = $this->issueNumbered($result);
        Sanctum::actingAs($this->makeUser());

        $this->putJson("/api/exam-results/{$result->id}", ['practical_grade' => 'unsatisfactory'])
            ->assertOk()
            ->assertJsonPath('warning', null);

        $this->assertSame('unsatisfactory', $result->fresh()->practical_grade);
        $fresh = $certificate->fresh();
        $this->assertNotNull($fresh);
        $this->assertEquals($certificate->data, $fresh->data);
        Storage::disk('local')->assertExists($fresh->generated_path);
        Exceptions::assertNothingReported();
    }

    public function test_theory_unsatisfactory_keeps_guvohnoma(): void
    {
        $result = $this->makeResult($this->makeGuvohnomaExam(), 'good');
        $certificate = app(CertificateService::class)->issue($result);
        Sanctum::actingAs($this->makeUser());

        $this->putJson("/api/exam-results/{$result->id}", ['grade' => 'unsatisfactory'])
            ->assertOk()
            ->assertJsonPath('warning', null);

        $this->assertFalse($result->fresh()->is_passed);
        $this->assertNotNull($certificate->fresh());
        Exceptions::assertNothingReported();
    }

    public function test_bulk_unsatisfactory_practical_deletes_unsigned_guvohnoma(): void
    {
        $exam = $this->makeGuvohnomaExam();
        $result = $this->makeResult($exam, 'good');
        $certificate = app(CertificateService::class)->issue($result);
        Sanctum::actingAs($this->makeUser());

        $this->postJson('/api/exam-results/bulk', ['results' => [[
            'periodic_exam_id' => $exam->id,
            'employee_id'      => $result->employee_id,
            'grade'            => 'good',
            'practical_grade'  => 'unsatisfactory',
        ]]])->assertCreated()->assertJsonMissingPath('0.warning');

        $this->assertNull(Certificate::find($certificate->id));
        Exceptions::assertNothingReported();
    }

    public function test_render_failure_returns_warning_and_retries(): void
    {
        $result = $this->makeResult($this->makeGuvohnomaExam(), 'good');
        $certificate = $this->issueNumbered($result);
        $renderer = new class extends CertificatePdf
        {
            public int $calls = 0;

            public function render(iterable $certificates): string
            {
                if (++$this->calls === 1) {
                    throw new RuntimeException('dompdf');
                }

                return parent::render($certificates);
            }
        };
        $this->app->instance(CertificatePdf::class, $renderer);
        Sanctum::actingAs($this->makeUser());

        $this->putJson("/api/exam-results/{$result->id}", ['practical_grade' => 'excellent'])
            ->assertOk()
            ->assertJsonPath('practical_grade', 'excellent')
            ->assertJsonPath('warning', "Guvohnomani yangilab bo'lmadi. Sertifikatlar sahifasida tekshiring.");
        Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'dompdf');
        // PDF chizilmadi — eski ma'lumot qoladi, shunda keyingi qayta yaratish PDF'ni albatta qayta chizadi.
        $this->assertNull($certificate->fresh()->data['practical_grade']);

        $this->postJson("/api/certificates/{$certificate->id}/regenerate")
            ->assertOk()
            ->assertJsonPath('data.practical_grade', 'excellent');
        $this->assertSame(2, $renderer->calls);
        Storage::disk('local')->assertExists($certificate->fresh()->generated_path);
    }

    public function test_online_then_practical_grade_flow(): void
    {
        $exam = $this->makeGuvohnomaExam();

        $this->takeTest($this->makeSession($exam, $this->makeEmployee($exam)), true)
            ->assertOk()
            ->assertJsonPath('certificate.kind', 'guvohnoma')
            ->assertJsonPath('certificate.number', null);

        $certificate = Certificate::sole();
        $this->assertSame('guvohnoma', $certificate->kind);
        $this->assertNull($certificate->data['practical_grade']);
        Sanctum::actingAs($this->makeUser());

        $this->putJson("/api/exam-results/{$certificate->exam_result_id}", ['practical_grade' => 'good'])->assertOk();
        $this->assertSame('good', $certificate->fresh()->data['practical_grade']);

        $this->putJson("/api/certificates/{$certificate->id}/number", ['number' => '0000052'])->assertOk();
        $pdf = "certificates/generated/{$certificate->id}.pdf";
        Storage::disk('local')->assertExists($pdf);

        $this->putJson("/api/exam-results/{$certificate->exam_result_id}", ['practical_grade' => 'unsatisfactory'])
            ->assertOk()
            ->assertJsonPath('warning', null);
        $this->assertNull(Certificate::find($certificate->id));
        Storage::disk('local')->assertMissing($pdf);
        Exceptions::assertNothingReported();
    }
}
