<?php

namespace Tests\Feature\Isolation;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Migratsiya DDL bajaradi — DatabaseMigrations. Global (tashkilotsiz) yozuv eski shaklda yoziladi,
 * keyin migratsiya ishga tushiriladi.
 */
class CertificateSettingsMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private object $migration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migration = require database_path('migrations/2026_12_16_000003_scope_certificate_settings_to_organizations.php');
        $this->migration->down();
    }

    private function org(string $code): int
    {
        return DB::table('organizations')->insertGetId(['name' => "Org {$code}", 'code' => $code, 'type' => 'branch']);
    }

    public function test_global_row_copied_to_every_org_and_rerunnable(): void
    {
        DB::table('certificate_settings')->insert([
            'institution_name' => '"JAHON" MCHJ', 'commission_chair_name' => 'J. Xasanov',
            'director_name' => 'A. Bazarova', 'inspector_name' => 'M. Yurev', 'city' => 'Urganch sh.',
        ]);
        $a = $this->org('A');
        $b = $this->org('B');

        $this->migration->up();

        $rows = DB::table('certificate_settings')->orderBy('organization_id')->get();
        $this->assertSame([$a, $b], $rows->pluck('organization_id')->map(fn ($v) => (int) $v)->all());
        foreach ($rows as $row) {
            $this->assertSame('"JAHON" MCHJ', $row->institution_name);
            $this->assertSame('Urganch sh.', $row->city);
            $this->assertSame('A. Bazarova', $row->director_name);
        }

        $this->migration->up();
        $this->assertSame(2, DB::table('certificate_settings')->count());
    }

    public function test_up_without_global_row_or_organizations_does_not_fail(): void
    {
        $this->migration->up();
        $this->assertSame(0, DB::table('certificate_settings')->count());

        $this->migration->down();
        $this->org('A');
        $this->migration->up();
        $this->assertSame(0, DB::table('certificate_settings')->count());
    }
}
