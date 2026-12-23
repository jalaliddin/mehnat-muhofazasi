<?php

namespace Tests\Feature\Guvohnoma;

use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class PublicGuvohnomaTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function issueGuvohnoma()
    {
        $exam = $this->makeGuvohnomaExam();

        return app(CertificateService::class)->issue($this->makeResult($exam));
    }

    public function test_show_guvohnoma(): void
    {
        $cert = $this->issueGuvohnoma();

        $this->getJson("/api/public/certificates/{$cert->public_code}")
            ->assertOk()
            ->assertJsonPath('kind', 'guvohnoma')
            ->assertJsonPath('profession', 'Slesar-remontchi')
            ->assertJsonPath('qualification_rank', 'II')
            ->assertJsonPath('theory_hours', 100)
            ->assertJsonPath('practical_hours', 60)
            ->assertJsonMissingPath('photo_path')
            ->assertJsonMissingPath('id');
    }

    public function test_show_certificate_has_certificate_kind(): void
    {
        $cert = app(CertificateService::class)->issue($this->makeResult($this->makeExam()));

        $this->getJson("/api/public/certificates/{$cert->public_code}")
            ->assertOk()
            ->assertJsonPath('kind', 'certificate')
            ->assertJsonMissingPath('profession');
    }

    public function test_unsigned_guvohnoma_download_404(): void
    {
        $svc = app(CertificateService::class);
        $cert = $this->issueGuvohnoma();

        $this->getJson("/api/public/certificates/{$cert->public_code}/download")
            ->assertNotFound()
            ->assertJsonPath('message', 'Guvohnoma hali imzolanmagan');

        $cert = $svc->setNumber($cert, 'G-1');
        $svc->storeSigned($cert, UploadedFile::fake()->image('scan.png'), $this->makeUser());

        $response = $this->get("/api/public/certificates/{$cert->public_code}/download")->assertOk();
        $this->assertStringContainsString('guvohnoma-', $response->headers->get('Content-Disposition'));
    }

    public function test_unknown_code_404(): void
    {
        $this->getJson('/api/public/certificates/nope')
            ->assertNotFound()
            ->assertJsonPath('message', 'Hujjat topilmadi');
    }

    public function test_online_submit_returns_kind(): void
    {
        $exam = $this->makeGuvohnomaExam();
        $session = $this->makeSession($exam, $this->makeEmployee($exam));

        $questions = $this->postJson("/api/public/exam-sessions/{$session->token}/start")->assertOk()->json('questions');
        $answers = collect($questions)->map(fn ($q) => [
            'exam_session_question_id' => $q['exam_session_question_id'],
            'selected_option'          => 'A',
        ])->all();

        $this->postJson("/api/public/exam-sessions/{$session->token}/submit", ['answers' => $answers])
            ->assertOk()
            ->assertJsonPath('certificate.kind', 'guvohnoma');

        $this->getJson("/api/public/exam-sessions/{$session->token}")
            ->assertOk()
            ->assertJsonPath('certificate.kind', 'guvohnoma');
    }
}
