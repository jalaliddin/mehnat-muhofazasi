<?php

namespace Tests\Feature\Guvohnoma;

use App\Services\CertificatePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CertificateFixtures;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GuvohnomaPdfTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    private function pageCount(string $pdf): int
    {
        return preg_match_all('#/Type\s*/Page[^s]#', $pdf);
    }

    private function data(array $override = []): array
    {
        return array_merge([
            'full_name'          => 'Jurayev Elyor Baxtiyorovich',
            'institution_name'   => 'OOO "NAMUNA O\'QUV MARKAZI"',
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
        ], $override);
    }

    private function guvohnoma(array $data = [], ?\App\Models\PeriodicExam $exam = null)
    {
        $exam ??= $this->makeGuvohnomaExam();

        return $this->makeCertificate($this->makeResult($exam), [
            'kind' => 'guvohnoma', 'number' => '0000052', 'data' => $this->data($data),
        ]);
    }

    public function test_guvohnoma_html_contains_sample_texts(): void
    {
        $html = app(CertificatePdf::class)->html([$this->guvohnoma()]);

        foreach (['GUVOHNOMA', '№ 0000052', 'JURAYEV ELYOR BAXTIYOROVICH', '01.11.2026 dan', '20.11.2026 gacha',
            'SLESAR-REMONTCHI', 'kasbi bo', 'II-razryad', '100 soat', '60 soat', e("A'lo"), 'Yaxshi', '№ 45',
            '23.12.2026', 'Komissiya raisi', 'Ta', 'lim muassasasi rahbari', 'Davlat texnik inspektori', 'Berilgan sana'] as $needle) {
            $this->assertStringContainsString($needle, $html, $needle);
        }
        foreach (['Xasanov', 'Bazarova', 'Yurev'] as $name) {
            $this->assertStringNotContainsString($name, $html);
        }
    }

    public function test_guvohnoma_is_one_landscape_page(): void
    {
        $pdf = app(CertificatePdf::class)->render([$this->guvohnoma()]);

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(1, $this->pageCount($pdf));
        $this->assertMatchesRegularExpression('#/MediaBox\s*\[0(\.0+)? 0(\.0+)? 841\.89\d* 595\.28\d*\]#', $pdf);
    }

    public function test_photo_embedded_when_present_blank_frame_otherwise(): void
    {
        Storage::fake('local');
        $img = imagecreatetruecolor(600, 800);
        ob_start();
        imagejpeg($img);
        Storage::disk('local')->put('employees/photos/1-abc.jpg', ob_get_clean());

        $service = app(CertificatePdf::class);

        $with = $service->html([$this->guvohnoma(['photo_path' => 'employees/photos/1-abc.jpg'])]);
        $this->assertStringContainsString('data:image/jpeg;base64,', $with);

        foreach ([null, 'employees/photos/missing.jpg'] as $path) {
            $html = $service->html([$this->guvohnoma(['photo_path' => $path])]);
            $this->assertStringContainsString('3×4', $html);
            $this->assertStringNotContainsString('data:image/jpeg', $html);
        }
    }

    public function test_blank_fields_render_as_lines_on_one_page(): void
    {
        $cert = $this->makeCertificate($this->makeResult($this->makeGuvohnomaExam()), [
            'kind' => 'guvohnoma', 'number' => null, 'data' => ['full_name' => 'Aliyev Vali'],
        ]);
        $service = app(CertificatePdf::class);

        $this->assertStringContainsString('______', $service->html([$cert]));
        $this->assertSame(1, $this->pageCount($service->render([$cert])));
    }

    public function test_long_texts_stay_on_one_page(): void
    {
        $cert = $this->guvohnoma([
            'full_name'        => str_repeat('Abdurahmonov ', 10),
            'institution_name' => str_repeat('"JAHON MEHNAT" MCHJ ', 8),
            'profession'       => str_repeat('Slesar ', 18),
        ]);

        $this->assertSame(1, $this->pageCount(app(CertificatePdf::class)->render([$cert])));
    }

    public function test_print_uses_group_kind_template(): void
    {
        $admin = $this->makeUser('admin');
        $exam = $this->makeGuvohnomaExam();
        Sanctum::actingAs($admin);
        $this->guvohnoma([], $exam);
        $this->makeCertificate($this->makeResult($exam), [
            'kind' => 'guvohnoma', 'number' => '0000053', 'data' => $this->data(),
        ]);

        $res = $this->get("/api/certificates/print?periodic_exam_id={$exam->id}")->assertOk();

        $this->assertStringContainsString("guvohnomalar-{$exam->id}.pdf", $res->headers->get('Content-Disposition'));
        $this->assertSame(2, $this->pageCount($res->getContent()));

        $empty = $this->makeGuvohnomaExam();
        $this->getJson("/api/certificates/print?periodic_exam_id={$empty->id}")
            ->assertStatus(404)
            ->assertJson(['message' => "Chop etish uchun raqamlangan, imzolanmagan guvohnoma yo'q"]);
    }

    public function test_print_mixed_kinds_outputs_only_group_kind(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $exam = $this->makeGuvohnomaExam();
        $this->makeCertificate($this->makeResult($exam), ['kind' => 'certificate', 'number' => 'S-1']);
        $this->guvohnoma([], $exam);

        $res = $this->get("/api/certificates/print?periodic_exam_id={$exam->id}")->assertOk();

        $this->assertStringContainsString("guvohnomalar-{$exam->id}.pdf", $res->headers->get('Content-Disposition'));
        $this->assertSame(1, $this->pageCount($res->getContent()));
    }
}
