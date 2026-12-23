<?php

namespace Tests\Feature\Guvohnoma;

use App\Exceptions\CertificateException;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class GuvohnomaNumberTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_numbers_unique_per_kind(): void
    {
        $org = $this->makeOrganization();
        $service = app(CertificateService::class);
        $certificate = $service->issue($this->makeResult($this->makeExam($org)));
        $exam = $this->makeGuvohnomaExam($org);
        $first = $service->issue($this->makeResult($exam));
        $second = $service->issue($this->makeResult($exam));
        Sanctum::actingAs($this->makeUser());

        $this->putJson("/api/certificates/{$certificate->id}/number", ['number' => '0001'])->assertOk();
        $this->putJson("/api/certificates/{$first->id}/number", ['number' => '0001'])
            ->assertOk()
            ->assertJsonPath('number', '0001');

        $this->putJson("/api/certificates/{$second->id}/number", ['number' => '0001'])
            ->assertStatus(422)
            ->assertJsonPath('errors.number.0', 'Bu raqam boshqa guvohnomaga berilgan');
        $this->putJson("/api/certificates/{$second->id}/number", ['number' => ''])
            ->assertStatus(422)
            ->assertJsonPath('errors.number.0', 'Guvohnoma raqamini kiriting');
        $this->assertNull($second->fresh()->number);

        $this->expectExceptionObject(new CertificateException('Bu raqam boshqa guvohnomaga berilgan'));
        $service->setNumber($second->fresh(), '0001');
    }

    public function test_bulk_numbers_unique_per_kind(): void
    {
        $org = $this->makeOrganization();
        $this->issueNumbered($this->makeResult($this->makeExam($org)), 'C-1');
        $exam = $this->makeGuvohnomaExam($org);
        $this->issueNumbered($this->makeResult($exam), 'G-1');
        $guvohnoma = app(CertificateService::class)->issue($this->makeResult($exam));
        Sanctum::actingAs($this->makeUser());

        $this->putJson('/api/certificates/numbers', ['items' => [['id' => $guvohnoma->id, 'number' => 'G-1']]])
            ->assertStatus(422)
            ->assertJsonPath('errors', ['items.0.number' => ['Bu raqam boshqa guvohnomaga berilgan']]);
        $this->putJson('/api/certificates/numbers', ['items' => [['id' => $guvohnoma->id, 'number' => '']]])
            ->assertStatus(422)
            ->assertJsonPath('errors', ['items.0.number' => ['Guvohnoma raqamini kiriting']]);
        $this->assertNull($guvohnoma->fresh()->number);

        $this->putJson('/api/certificates/numbers', ['items' => [['id' => $guvohnoma->id, 'number' => 'C-1']]])
            ->assertOk()
            ->assertJsonPath('updated', 1);
        $this->assertSame('C-1', $guvohnoma->fresh()->number);
        Storage::disk('local')->assertExists("certificates/generated/{$guvohnoma->id}.pdf");
    }

    public function test_signed_guvohnoma_number_locked(): void
    {
        $guvohnoma = $this->issueNumbered($this->makeResult($this->makeGuvohnomaExam()), '0001');
        $guvohnoma->update(['signed_path' => 'certificates/signed/x.pdf']);
        Sanctum::actingAs($this->makeUser());

        $this->putJson("/api/certificates/{$guvohnoma->id}/number", ['number' => '0002'])
            ->assertStatus(422)
            ->assertJsonPath('message', "Imzolangan guvohnoma raqamini o'zgartirib bo'lmaydi");
        $this->putJson('/api/certificates/numbers', ['items' => [['id' => $guvohnoma->id, 'number' => '0002']]])
            ->assertStatus(422)
            ->assertJsonPath('errors', ['items.0.number' => ["Imzolangan guvohnoma raqamini o'zgartirib bo'lmaydi"]]);
        $this->assertSame('0001', $guvohnoma->fresh()->number);
    }

    public function test_upload_signed_requires_guvohnoma_number(): void
    {
        $guvohnoma = app(CertificateService::class)->issue($this->makeResult($this->makeGuvohnomaExam()));
        Sanctum::actingAs($this->makeUser());

        $this->post("/api/certificates/{$guvohnoma->id}/signed", ['file' => UploadedFile::fake()->image('scan.png')], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Avval guvohnoma raqamini kiriting');
    }
}
