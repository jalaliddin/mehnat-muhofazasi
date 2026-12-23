<?php

namespace Tests\Feature\Guvohnoma;

use App\Models\Certificate;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class EmployeePhotoTest extends TestCase
{
    use CertificateFixtures, DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function employee(?\App\Models\PeriodicExam $exam = null)
    {
        return $this->makeEmployee($exam ?? $this->makeExam());
    }

    public function test_upload_crops_to_3x4_jpeg(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $employee = $this->employee();

        $this->post("/api/employees/{$employee->id}/photo", [
            'photo' => UploadedFile::fake()->image('p.png', 1000, 1000),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('id', $employee->id);

        $path = $employee->fresh()->photo_path;
        $this->assertStringStartsWith("employees/photos/{$employee->id}-", $path);
        $this->assertStringEndsWith('.jpg', $path);
        $info = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertSame([600, 800, 'image/jpeg'], [$info[0], $info[1], $info['mime']]);
    }

    public function test_large_png_is_flattened_and_resized(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $employee = $this->employee();

        // Paletli shaffof PNG: xotirani tejaydi, lekin yuklangan rasm baribir to'liq ochiladi (4000x3000).
        $img = imagecreate(4000, 3000);
        imagecolortransparent($img, imagecolorallocate($img, 0, 0, 0));
        $file = tempnam(sys_get_temp_dir(), 'png').'.png';
        imagepng($img, $file);
        unset($img);
        $upload = new UploadedFile($file, 'big.png', 'image/png', null, true);

        $this->post("/api/employees/{$employee->id}/photo", ['photo' => $upload], ['Accept' => 'application/json'])->assertOk();

        $out = imagecreatefromstring(Storage::disk('local')->get($employee->fresh()->photo_path));
        $this->assertSame([600, 800], [imagesx($out), imagesy($out)]);
        $rgb = imagecolorsforindex($out, imagecolorat($out, 2, 2));
        foreach (['red', 'green', 'blue'] as $c) {
            $this->assertGreaterThanOrEqual(250, $rgb[$c]);
        }
    }

    public function test_rejects_wrong_type_and_size(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $employee = $this->employee();
        $headers = ['Accept' => 'application/json'];

        $this->post("/api/employees/{$employee->id}/photo", [
            'photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
        ], $headers)->assertStatus(422)->assertJsonValidationErrors('photo');

        $this->post("/api/employees/{$employee->id}/photo", [
            'photo' => UploadedFile::fake()->image('b.jpg')->size(6000),
        ], $headers)->assertStatus(422)->assertJsonValidationErrors('photo');
    }

    public function test_photo_validation_message_is_uzbek(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $employee = $this->employee();

        $this->post("/api/employees/{$employee->id}/photo", [
            'photo' => UploadedFile::fake()->image('b.jpg')->size(6000),
        ], ['Accept' => 'application/json', 'Accept-Language' => 'uz'])
            ->assertStatus(422)
            ->assertJsonPath('errors.photo.0', 'Rasm hajmi 5120 kilobaytdan oshmasligi kerak.');
    }

    public function test_upload_succeeds_with_warning_when_guvohnoma_render_fails(): void
    {
        \Illuminate\Support\Facades\Exceptions::fake();
        Sanctum::actingAs($this->makeUser('admin'));
        $result = $this->makeResult($this->makeGuvohnomaExam());
        $certificate = $this->issueNumbered($result);
        $this->app->instance(\App\Services\CertificatePdf::class, new class extends \App\Services\CertificatePdf
        {
            public function render(iterable $certificates): string
            {
                throw new \RuntimeException('dompdf');
            }
        });

        $this->post("/api/employees/{$result->employee_id}/photo", ['photo' => UploadedFile::fake()->image('a.jpg', 300, 400)], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('warning', "Guvohnomani yangilab bo'lmadi. Sertifikatlar sahifasida tekshiring.");

        $this->assertNotNull($result->employee->fresh()->photo_path);
        $this->assertNull($certificate->fresh()->data['photo_path']);
        \Illuminate\Support\Facades\Exceptions::assertReported(fn (\RuntimeException $e) => $e->getMessage() === 'dompdf');
    }

    public function test_rejects_images_over_50_megapixels(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $employee = $this->employee();

        // Faqat sarlavhasi 8000x6300 deb e'lon qilingan kichik PNG (haqiqiy 50 MP rasm yaratilmaydi)
        $ihdr = pack('NNCCCCC', 8000, 6300, 8, 2, 0, 0, 0);
        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $png = "\x89PNG\r\n\x1a\n".$chunk('IHDR', $ihdr).$chunk('IDAT', "\x78\x9c\x03\x00\x00\x00\x00\x01").$chunk('IEND', '');
        $file = tempnam(sys_get_temp_dir(), 'png').'.png';
        file_put_contents($file, $png);

        $this->post("/api/employees/{$employee->id}/photo", [
            'photo' => new UploadedFile($file, 'huge.png', 'image/png', null, true),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('errors.photo.0', "Rasm o'lchami juda katta (50 megapikseldan oshmasin)");

        $this->assertEmpty(Storage::disk('local')->allFiles('employees/photos'));
        $this->assertNull($employee->fresh()->photo_path);
    }

    public function test_replacing_deletes_old_file(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $employee = $this->employee();
        $headers = ['Accept' => 'application/json'];

        $this->post("/api/employees/{$employee->id}/photo", ['photo' => UploadedFile::fake()->image('a.jpg', 300, 400)], $headers)->assertOk();
        $old = $employee->fresh()->photo_path;
        $this->post("/api/employees/{$employee->id}/photo", ['photo' => UploadedFile::fake()->image('b.jpg', 300, 400)], $headers)->assertOk();
        $new = $employee->fresh()->photo_path;

        $this->assertNotSame($old, $new);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($new);
    }

    public function test_delete_removes_file_and_path(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $employee = $this->employee();
        $this->post("/api/employees/{$employee->id}/photo", ['photo' => UploadedFile::fake()->image('a.jpg', 300, 400)], ['Accept' => 'application/json'])->assertOk();
        $path = $employee->fresh()->photo_path;

        $this->deleteJson("/api/employees/{$employee->id}/photo")->assertOk();

        $this->assertNull($employee->fresh()->photo_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_get_streams_photo_or_404(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $employee = $this->employee();

        $this->getJson("/api/employees/{$employee->id}/photo")->assertNotFound()->assertJsonPath('message', 'Rasm yo\'q');

        $this->post("/api/employees/{$employee->id}/photo", ['photo' => UploadedFile::fake()->image('a.jpg', 300, 400)], ['Accept' => 'application/json'])->assertOk();

        $response = $this->get("/api/employees/{$employee->id}/photo")->assertOk();
        $this->assertStringStartsWith('image/jpeg', $response->headers->get('Content-Type'));
    }

    public function test_photo_access_rules(): void
    {
        $orgA = $this->makeOrganization();
        $orgB = $this->makeOrganization();
        $employee = $this->employee($this->makeExam($orgA));
        $headers = ['Accept' => 'application/json'];
        $upload = fn () => ['photo' => UploadedFile::fake()->image('a.jpg', 300, 400)];
        $url = "/api/employees/{$employee->id}/photo";

        $this->getJson($url)->assertUnauthorized();

        foreach ([$this->makeUser('operator', $orgB), $this->makeUser('auditor')] as $user) {
            Sanctum::actingAs($user);
            $this->get($url, $headers)->assertForbidden();
            $this->post($url, $upload(), $headers)->assertForbidden();
            $this->deleteJson($url)->assertForbidden();
        }

        Sanctum::actingAs($this->makeUser('operator', $orgA));
        $this->post($url, $upload(), $headers)->assertOk();
        $this->get($url, $headers)->assertOk();
        $this->deleteJson($url)->assertOk();
    }

    public function test_upload_refreshes_numbered_unsigned_guvohnoma(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $exam = $this->makeGuvohnomaExam();
        $result = $this->makeResult($exam);
        $certificate = $this->issueNumbered($result);
        $this->assertNull($certificate->fresh()->data['photo_path']);

        $this->post("/api/employees/{$result->employee_id}/photo", ['photo' => UploadedFile::fake()->image('a.jpg', 300, 400)], ['Accept' => 'application/json'])->assertOk();

        $certificate = $certificate->fresh();
        $this->assertSame($result->employee->fresh()->photo_path, $certificate->data['photo_path']);
        Storage::disk('local')->assertExists($certificate->generated_path);
    }

    public function test_signed_guvohnoma_data_is_untouched_and_disqualified_does_not_fail(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $exam = $this->makeGuvohnomaExam();
        $signed = $this->issueNumbered($this->makeResult($exam, 'good', $employee = $this->makeEmployee($exam)));
        $signed->update(['signed_path' => 'certificates/signed/x.pdf']);
        $before = $signed->fresh()->data;

        // Boshqa guruhda shu xodimning hujjati: natija keyin qoniqarsiz bo'lib qolgan
        $exam2 = $this->makeGuvohnomaExam($exam->organization);
        $result2 = $this->makeResult($exam2, 'good', $employee);
        $this->issueNumbered($result2);
        $result2->update(['practical_grade' => 'unsatisfactory']);

        $this->post("/api/employees/{$employee->id}/photo", ['photo' => UploadedFile::fake()->image('a.jpg', 300, 400)], ['Accept' => 'application/json'])->assertOk();

        $this->assertEquals($before, Certificate::find($signed->id)->data);
    }
}
