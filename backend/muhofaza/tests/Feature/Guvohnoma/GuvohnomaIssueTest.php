<?php

namespace Tests\Feature\Guvohnoma;

use App\Models\Certificate;
use App\Models\CertificateSetting;
use App\Models\ExamResult;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class GuvohnomaIssueTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private const GUVOHNOMA_KEYS = [
        'full_name', 'institution_name', 'course_start_date', 'course_end_date', 'profession', 'qualification_rank',
        'theory_hours', 'practical_hours', 'theory_grade', 'practical_grade', 'protocol_number', 'protocol_date',
        'issue_date', 'photo_path',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_build_data_for_guvohnoma(): void
    {
        $org = $this->makeOrganization();
        CertificateSetting::forOrganization($org->id)->update(['institution_name' => "«NAMUNA O'QUV MARKAZI» MCHJ"]);
        $exam = $this->makeGuvohnomaExam($org);
        $employee = $this->makeEmployee($exam, 'Jurayev Elyor Baxtiyorovich');
        $result = $this->makeResult($exam, 'excellent', $employee, Carbon::parse('2026-12-20 10:00'));
        $result->update(['practical_grade' => 'good']);
        $service = app(CertificateService::class);

        $this->assertSame([
            'full_name'          => 'Jurayev Elyor Baxtiyorovich',
            'institution_name'   => "«NAMUNA O'QUV MARKAZI» MCHJ",
            'course_start_date'  => '2026-11-01',
            'course_end_date'    => '2026-11-20',
            'profession'         => 'Slesar-remontchi',
            'qualification_rank' => 'II',
            'theory_hours'       => 100,
            'practical_hours'    => 60,
            'theory_grade'       => 'excellent',
            'practical_grade'    => 'good',
            'protocol_number'    => '45',
            'protocol_date'      => '2026-12-23',
            'issue_date'         => '2026-12-23',
            'photo_path'         => null,
        ], $service->buildData($result->fresh()));

        $employee->update(['photo_path' => 'employees/photos/12-a1b2c3d4.jpg']);
        $this->assertSame('employees/photos/12-a1b2c3d4.jpg', $service->buildData($result->fresh())['photo_path']);
    }

    public function test_issue_date_falls_back_to_result_date(): void
    {
        $exam = $this->makeGuvohnomaExam(null, ['protocol_date' => null]);
        $result = $this->makeResult($exam, 'good', null, Carbon::parse('2026-12-20 10:00'));

        $data = app(CertificateService::class)->buildData($result->fresh());

        $this->assertNull($data['protocol_date']);
        $this->assertSame('2026-12-20', $data['issue_date']);
    }

    public function test_generate_follows_guvohnoma_rule(): void
    {
        $exam = $this->makeGuvohnomaExam();
        $a = $this->makeResult($exam, 'good');
        $b = $this->makeResult($exam, 'good');
        $b->update(['practical_grade' => 'unsatisfactory']);
        $c = $this->makeResult($exam, 'unsatisfactory');
        Sanctum::actingAs($this->makeUser());

        $response = $this->postJson('/api/certificates/generate', ['periodic_exam_id' => $exam->id])
            ->assertOk()
            ->assertJson(['created' => 1, 'regenerated' => 0, 'skipped_signed' => 0]);

        $this->assertContains("Amaliy baho kiritilmagan: 1 ta o'quvchi", $response->json('warnings'));
        $this->assertSame('guvohnoma', $a->fresh()->certificate->kind);
        $this->assertNull($b->fresh()->certificate);
        $this->assertNull($c->fresh()->certificate);
    }

    public function test_regenerate_rejects_unsatisfactory_practical(): void
    {
        $result = $this->makeResult($this->makeGuvohnomaExam(), 'good');
        $certificate = app(CertificateService::class)->issue($result);
        ExamResult::whereKey($result->id)->update(['practical_grade' => 'unsatisfactory']);
        Sanctum::actingAs($this->makeUser());

        $this->postJson("/api/certificates/{$certificate->id}/regenerate")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Amaliy baho qoniqarsiz — guvohnoma berilmaydi');
    }

    public function test_guvohnoma_warnings(): void
    {
        $exam = $this->makeExam(null, [
            'document_kind'       => 'guvohnoma',
            'course_start_date'   => null,
            'course_end_date'     => null,
            'certificate_type_id' => null,
        ]);
        $this->makeResult($exam, 'good');
        $this->makeResult($exam, 'unsatisfactory');
        $service = app(CertificateService::class);

        $expected = [
            'Kurs sanalari kiritilmagan',
            'Kasb kiritilmagan',
            'Razryad kiritilmagan',
            'Nazariy yoki amaliy soat kiritilmagan',
            'Bayonnoma raqami yoki sanasi kiritilmagan',
            "Amaliy baho kiritilmagan: 1 ta o'quvchi",
            'Muassasa nomi kiritilmagan (Sertifikat sozlamalari)',
        ];
        $this->assertSame($expected, $service->missingFieldWarnings($exam->fresh()));

        config(['app.env' => 'production', 'app.url' => 'http://localhost']);
        $this->assertSame([
            ...$expected,
            "APP_URL localhost'ga qaragan — QR kod ishlamaydi. Serverda APP_URL ni sayt domeniga sozlang",
        ], $service->missingFieldWarnings($exam->fresh()));
    }

    public function test_index_filters_by_kind(): void
    {
        $service = app(CertificateService::class);
        $certificate = $service->issue($this->makeResult($this->makeExam()));
        $guvohnoma = $service->issue($this->makeResult($this->makeGuvohnomaExam()));
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/certificates?kind=guvohnoma')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $guvohnoma->id)
            ->assertJsonPath('data.0.kind', 'guvohnoma');
        $this->getJson('/api/certificates?kind=certificate')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $certificate->id);
        $this->getJson('/api/certificates')->assertJsonPath('total', 2);
    }

    public function test_download_filename_uses_kind(): void
    {
        $exam = $this->makeGuvohnomaExam();
        $numbered = $this->issueNumbered($this->makeResult($exam), '0000052');
        $plain = app(CertificateService::class)->issue($this->makeResult($exam));
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $response = $this->get("/api/certificates/{$numbered->id}/download")->assertOk();
        $this->assertStringContainsString('guvohnoma-0000052.pdf', $response->headers->get('Content-Disposition'));

        app(CertificateService::class)->storeSigned($numbered, UploadedFile::fake()->image('scan.png'), $user);
        $response = $this->get("/api/certificates/{$numbered->id}/download?type=signed")->assertOk();
        $this->assertStringContainsString('guvohnoma-0000052-imzoli.png', $response->headers->get('Content-Disposition'));

        $this->getJson("/api/certificates/{$plain->id}/download")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Avval guvohnoma raqamini kiriting');
    }

    public function test_switch_kind_rebuilds_guvohnoma_data(): void
    {
        $exam = $this->makeExam();
        $certificate = app(CertificateService::class)->issue($this->makeResult($exam, 'excellent'));
        Sanctum::actingAs($this->makeUser());

        $this->putJson("/api/periodic-exams/{$exam->id}", [
            'document_kind'      => 'guvohnoma',
            'profession'         => 'Slesar-remontchi',
            'qualification_rank' => 'II',
            'theory_hours'       => 100,
            'practical_hours'    => 60,
            'protocol_number'    => '45',
            'protocol_date'      => '2026-12-23',
        ])->assertOk();

        $fresh = $certificate->fresh();
        $this->assertSame('guvohnoma', $fresh->kind);
        $this->assertEqualsCanonicalizing(self::GUVOHNOMA_KEYS, array_keys($fresh->data));
        $this->assertSame('Slesar-remontchi', $fresh->data['profession']);
        $this->assertSame('II', $fresh->data['qualification_rank']);
        $this->assertSame('excellent', $fresh->data['theory_grade']);
        $this->assertNull($fresh->data['practical_grade']);
        $this->assertSame('2026-12-23', $fresh->data['issue_date']);
    }

    public function test_issue_signed_guvohnoma_message_uses_kind(): void
    {
        $result = $this->makeResult($this->makeGuvohnomaExam(), 'good');
        $certificate = app(CertificateService::class)->issue($result);
        $certificate->update(['signed_path' => 'certificates/signed/x.pdf']);
        Sanctum::actingAs($this->makeUser());

        $this->postJson("/api/certificates/{$certificate->id}/regenerate")
            ->assertStatus(422)
            ->assertJsonPath('message', "Imzolangan guvohnomani qayta yaratib bo'lmaydi");
        $this->assertSame(1, Certificate::count());
    }
}
