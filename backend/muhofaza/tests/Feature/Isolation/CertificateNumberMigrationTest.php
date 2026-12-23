<?php

namespace Tests\Feature\Isolation;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class CertificateNumberMigrationTest extends TestCase
{
    use CertificateFixtures, DatabaseMigrations;

    public function test_existing_certificates_get_exam_organization_and_rerun_is_safe(): void
    {
        Storage::fake('local');
        $orgA = $this->makeOrganization('A');
        $orgB = $this->makeOrganization('B');
        $certA = $this->makeCertificate($this->makeResult($this->makeExam($orgA)), ['number' => '0451']);
        $certB = $this->makeCertificate($this->makeResult($this->makeExam($orgB)), ['number' => '0452']);

        $migration = require database_path('migrations/2026_12_16_000004_scope_certificate_numbers_to_organizations.php');
        // Guvohnoma migratsiyasi (kind) shu migratsiyaning indekslariga tayanadi — avval uni qaytaramiz.
        $guvohnoma = require database_path('migrations/2026_12_23_100001_add_guvohnoma_fields.php');
        $guvohnoma->down();
        $migration->down();
        $migration->up();
        $migration->up();
        $guvohnoma->up();

        $this->assertSame($orgA->id, (int) DB::table('certificates')->where('id', $certA->id)->value('organization_id'));
        $this->assertSame($orgB->id, (int) DB::table('certificates')->where('id', $certB->id)->value('organization_id'));
        DB::table('certificates')->where('id', $certB->id)->update(['number' => '0451']);
        $this->assertSame('0451', DB::table('certificates')->where('id', $certB->id)->value('number'));

        // Orqaga qaytarish (test tugashida) umumiy unique'ni tiklaydi — takroriy raqam bilan u yiqiladi.
        DB::table('certificates')->where('id', $certB->id)->update(['number' => '0452']);
    }
}
