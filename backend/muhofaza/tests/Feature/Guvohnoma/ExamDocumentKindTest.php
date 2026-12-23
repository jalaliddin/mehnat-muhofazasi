<?php

namespace Tests\Feature\Guvohnoma;

use App\Services\CertificateService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ExamDocumentKindTest extends TestCase
{
    use CertificateFixtures, DatabaseMigrations;

    public function test_store_and_update_guvohnoma_fields(): void
    {
        $admin = $this->makeUser('admin');
        $exam = $this->makeExam();
        Sanctum::actingAs($admin);

        $payload = [
            'organization_id'    => $exam->organization_id,
            'exam_type_id'       => $exam->exam_type_id,
            'title'              => 'Guvohnoma guruhi',
            'exam_date'          => '2026-12-23',
            'frequency_months'   => 12,
            'document_kind'      => 'guvohnoma',
            'profession'         => 'Slesar-remontchi',
            'qualification_rank' => 'II',
            'theory_hours'       => 100,
            'practical_hours'    => 60,
            'protocol_number'    => '45',
            'protocol_date'      => '2026-12-23',
        ];

        $response = $this->postJson('/api/periodic-exams', $payload)->assertCreated();
        $response->assertJsonFragment([
            'document_kind'      => 'guvohnoma',
            'profession'         => 'Slesar-remontchi',
            'qualification_rank' => 'II',
            'theory_hours'       => 100,
            'practical_hours'    => 60,
            'protocol_number'    => '45',
        ]);
        $this->assertStringStartsWith('2026-12-23', $response->json('protocol_date'));

        $id = $response->json('id');
        $this->putJson("/api/periodic-exams/{$id}", ['theory_hours' => 120])->assertOk();
        $this->assertSame(120, \App\Models\PeriodicExam::find($id)->theory_hours);
    }

    public function test_guvohnoma_field_validation(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $exam = $this->makeExam();

        $this->putJson("/api/periodic-exams/{$exam->id}", [
            'document_kind'      => 'x',
            'theory_hours'       => 0,
            'practical_hours'    => 2001,
            'qualification_rank' => str_repeat('a', 51),
        ])->assertStatus(422)->assertJsonValidationErrors([
            'document_kind', 'theory_hours', 'practical_hours', 'qualification_rank',
        ]);
    }

    public function test_switching_kind_converts_unsigned_documents(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->makeUser('admin'));
        $exam = $this->makeExam();
        $numbered = $this->issueNumbered($this->makeResult($exam, 'good'));
        $plain = app(CertificateService::class)->issue($this->makeResult($exam, 'good'));
        $oldPdf = $numbered->generated_path;
        Storage::disk('local')->assertExists($oldPdf);

        $numbered->update(['data' => array_merge($numbered->data, ['full_name' => 'ESKI'])]);
        $plain->update(['data' => array_merge($plain->data, ['full_name' => 'ESKI'])]);

        $this->putJson("/api/periodic-exams/{$exam->id}", ['document_kind' => 'guvohnoma'])->assertOk();

        $service = app(CertificateService::class);
        foreach ([$numbered, $plain] as $certificate) {
            $fresh = $certificate->fresh();
            $this->assertSame('guvohnoma', $fresh->kind);
            $this->assertNull($fresh->number);
            $this->assertNull($fresh->generated_path);
            $this->assertNotSame('ESKI', $fresh->data['full_name']);
            $this->assertEquals($service->buildData($fresh->examResult), $fresh->data);
        }
        Storage::disk('local')->assertMissing($oldPdf);
        $this->assertSame('guvohnoma', $exam->fresh()->document_kind);
    }

    public function test_switching_to_guvohnoma_deletes_disqualified_unsigned_documents(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->makeUser('admin'));
        $exam = $this->makeExam();
        $failedResult = $this->makeResult($exam, 'good');
        $failedResult->update(['practical_grade' => 'unsatisfactory']);
        $disqualified = $this->issueNumbered($failedResult);
        $kept = $this->issueNumbered($this->makeResult($exam, 'good'));
        Storage::disk('local')->assertExists($disqualified->generated_path);

        $this->putJson("/api/periodic-exams/{$exam->id}", ['document_kind' => 'guvohnoma'])->assertOk();

        $this->assertNull(\App\Models\Certificate::find($disqualified->id));
        Storage::disk('local')->assertMissing($disqualified->generated_path);
        $this->assertSame('guvohnoma', $kept->fresh()->kind);
    }

    public function test_cannot_switch_kind_with_signed_documents(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->makeUser('admin'));
        $exam = $this->makeExam();
        $signed = $this->issueNumbered($this->makeResult($exam));
        $signed->update(['signed_path' => 'certificates/signed/x.pdf']);

        $this->putJson("/api/periodic-exams/{$exam->id}", ['document_kind' => 'guvohnoma'])
            ->assertStatus(422)
            ->assertJsonPath('message', "Imzolangan hujjatlar bor — hujjat turini o'zgartirib bo'lmaydi");

        $this->assertSame('certificate', $exam->fresh()->document_kind);
        $this->assertSame('certificate', $signed->fresh()->kind);
        $this->assertNotNull($signed->fresh()->number);
    }

    public function test_same_kind_update_does_not_touch_documents(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->makeUser('admin'));
        $exam = $this->makeExam();
        $cert = $this->issueNumbered($this->makeResult($exam), 'A-1');
        $pdf = $cert->generated_path;

        $this->putJson("/api/periodic-exams/{$exam->id}", ['title' => 'Yangi nom', 'document_kind' => 'certificate'])->assertOk();

        $fresh = $cert->fresh();
        $this->assertSame('A-1', $fresh->number);
        $this->assertSame($pdf, $fresh->generated_path);
        Storage::disk('local')->assertExists($pdf);
    }

    public function test_operator_cannot_switch_other_org_exam_kind(): void
    {
        $exam = $this->makeExam();
        Sanctum::actingAs($this->makeUser('operator', $this->makeOrganization()));

        $this->putJson("/api/periodic-exams/{$exam->id}", ['document_kind' => 'guvohnoma'])->assertForbidden();
        $this->assertSame('certificate', $exam->fresh()->document_kind);
    }

    public function test_index_has_numbered_certificates_count(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->makeUser('admin'));
        $exam = $this->makeExam();
        $this->issueNumbered($this->makeResult($exam));
        app(CertificateService::class)->issue($this->makeResult($exam));

        $row = collect($this->getJson('/api/periodic-exams')->assertOk()->json())->firstWhere('id', $exam->id);
        $this->assertSame(1, $row['numbered_certificates_count']);
        $this->assertSame(2, $row['certificates_count']);
    }

    public function test_null_document_kind_rejected(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $exam = $this->makeExam();

        $this->postJson('/api/periodic-exams', [
            'organization_id'  => $exam->organization_id,
            'exam_type_id'     => $exam->exam_type_id,
            'title'            => 'Guruh',
            'exam_date'        => '2026-12-23',
            'frequency_months' => 12,
            'document_kind'    => null,
        ])->assertStatus(422)->assertJsonValidationErrors(['document_kind']);

        $this->putJson("/api/periodic-exams/{$exam->id}", ['document_kind' => null])
            ->assertStatus(422)->assertJsonValidationErrors(['document_kind']);
    }
}
