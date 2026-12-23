<?php

namespace Tests\Feature\Guvohnoma;

use App\Support\DocumentKind;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class GuvohnomaSchemaTest extends TestCase
{
    use CertificateFixtures, DatabaseMigrations;

    public function test_existing_certificates_become_certificate_kind_and_rerun_is_safe(): void
    {
        Storage::fake('local');
        $exam = $this->makeExam();
        $cert = $this->makeCertificate($this->makeResult($exam), ['number' => '0451']);

        $migration = require database_path('migrations/2026_12_23_100001_add_guvohnoma_fields.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('certificates', 'kind'));
        $migration->up();
        $migration->up();

        $this->assertSame('certificate', DB::table('certificates')->where('id', $cert->id)->value('kind'));
        $this->assertSame('certificate', DB::table('periodic_exams')->where('id', $exam->id)->value('document_kind'));
        $this->assertTrue(Schema::hasColumns('periodic_exams', [
            'profession', 'qualification_rank', 'theory_hours', 'practical_hours', 'protocol_number', 'protocol_date',
        ]));
        $this->assertTrue(Schema::hasColumn('exam_results', 'practical_grade'));
        $this->assertTrue(Schema::hasColumn('employees', 'photo_path'));
    }

    public function test_same_number_allowed_across_kinds_not_within(): void
    {
        Storage::fake('local');
        $org = $this->makeOrganization();
        $exam = $this->makeExam($org);
        $first = $this->makeCertificate($this->makeResult($exam), ['number' => '0001', 'kind' => 'certificate']);
        $second = $this->makeCertificate($this->makeResult($exam), ['number' => '0001', 'kind' => 'guvohnoma']);

        $this->assertSame('guvohnoma', $second->fresh()->kind);
        $this->assertSame('0001', $first->fresh()->number);

        try {
            $this->makeCertificate($this->makeResult($exam), ['number' => '0001', 'kind' => 'guvohnoma']);
            $this->fail('Bir turda takroriy raqam qabul qilindi');
        } catch (UniqueConstraintViolationException) {
            $this->addToAssertionCount(1);
        }

        // Test tugashida down() eski unique'ni tiklaydi — turlararo takror raqam u yiqiladi (spec 4.4).
        DB::table('certificates')->where('id', $second->id)->update(['number' => '0002']);
    }

    public function test_qualifies_for_document(): void
    {
        $certExam = $this->makeExam();
        $guvExam = $this->makeExam(null, ['document_kind' => 'guvohnoma']);

        $this->assertFalse($certExam->isGuvohnoma());
        $this->assertTrue($guvExam->isGuvohnoma());

        $r = $this->makeResult($certExam, 'good');
        $r->practical_grade = 'unsatisfactory';
        $this->assertTrue($r->qualifiesForDocument());

        $r = $this->makeResult($guvExam, 'good');
        $r->practical_grade = 'unsatisfactory';
        $this->assertFalse($r->qualifiesForDocument());

        $r->practical_grade = null;
        $this->assertTrue($r->qualifiesForDocument());

        $this->assertFalse($this->makeResult($guvExam, 'unsatisfactory')->qualifiesForDocument());
    }

    public function test_deleting_employee_deletes_photo(): void
    {
        Storage::fake('local');
        $employee = $this->makeEmployee($this->makeExam());
        Storage::disk('local')->put('employees/photos/1-abcdefgh.jpg', 'x');
        $employee->update(['photo_path' => 'employees/photos/1-abcdefgh.jpg']);

        $employee->delete();

        Storage::disk('local')->assertMissing('employees/photos/1-abcdefgh.jpg');
    }

    public function test_document_kind_messages(): void
    {
        $this->assertSame(
            'Bu raqam boshqa guvohnomaga berilgan',
            DocumentKind::message('guvohnoma', 'Bu raqam boshqa :nounga berilgan'),
        );
        $this->assertSame('Sertifikat hali imzolanmagan', DocumentKind::message('certificate', ':Noun hali imzolanmagan'));
        $this->assertSame('guvohnomalar', DocumentKind::filePrefix('guvohnoma', true));
        $this->assertSame('sertifikat', DocumentKind::filePrefix('certificate'));
        $this->assertSame(['certificate', 'guvohnoma'], DocumentKind::ALL);
    }
}
