<?php

namespace Tests\Feature\Guvohnoma;

use App\Models\Certificate;
use App\Models\SmsMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class GuvohnomaIntegrationTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['services.smsxabarnoma.key' => 'sk_test', 'app.url' => 'https://mehnatmuhofazasi.uz']);
    }

    private function photo(): array
    {
        return ['photo' => UploadedFile::fake()->image('p.jpg', 600, 800)];
    }

    private function guvohnoma(): Certificate
    {
        $org = $this->makeOrganization();
        $org->update(['sms_enabled' => true]);
        $exam = $this->makeGuvohnomaExam($org);
        $employee = $this->makeEmployee($exam);
        $employee->update(['phone' => '90 123 45 67']);

        return $this->makeCertificate($this->makeResult($exam, 'good', $employee), ['kind' => 'guvohnoma']);
    }

    public function test_registrar_manages_photo_in_own_org(): void
    {
        $employee = $this->makeEmployee($this->makeExam());
        Sanctum::actingAs($this->makeUser('registrar', $employee->organization));
        $h = ['Accept' => 'application/json'];

        $this->post("/api/employees/{$employee->id}/photo", $this->photo(), $h)->assertOk();
        $this->assertNotNull($employee->fresh()->photo_path);

        $this->get("/api/employees/{$employee->id}/photo", $h)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        $this->delete("/api/employees/{$employee->id}/photo", [], $h)->assertSuccessful();
        $this->assertNull($employee->fresh()->photo_path);
    }

    public function test_registrar_cannot_touch_other_org_photo(): void
    {
        $employee = $this->makeEmployee($this->makeExam());
        $other = $this->makeOrganization();
        Sanctum::actingAs($this->makeUser('registrar', $other));
        $h = ['Accept' => 'application/json'];

        $this->get("/api/employees/{$employee->id}/photo", $h)->assertForbidden();
        $this->post("/api/employees/{$employee->id}/photo", $this->photo(), $h)->assertForbidden();
        $this->delete("/api/employees/{$employee->id}/photo", [], $h)->assertForbidden();
    }

    public function test_auditor_still_denied_photo(): void
    {
        $employee = $this->makeEmployee($this->makeExam());
        Sanctum::actingAs($this->makeUser('auditor'));
        $h = ['Accept' => 'application/json'];

        $this->get("/api/employees/{$employee->id}/photo", $h)->assertForbidden();
        $this->post("/api/employees/{$employee->id}/photo", $this->photo(), $h)->assertForbidden();
    }

    public function test_signed_guvohnoma_upload_sms_says_guvohnoma(): void
    {
        Http::fake(['*/sms/send' => Http::response(['id' => 'p1', 'status' => 'QUEUED', 'parts' => 1])]);
        $certificate = $this->guvohnoma();
        Sanctum::actingAs($this->makeUser());

        $this->post(
            "/api/certificates/{$certificate->id}/signed",
            ['file' => UploadedFile::fake()->image('scan.png')],
            ['Accept' => 'application/json'],
        )->assertOk();

        $certificate->refresh();
        $expected = "Tabriklaymiz, Aliyev Vali! Imtihondan muvaffaqiyatli o'tdingiz, guvohnomangiz tayyor: https://mehnatmuhofazasi.uz/s/{$certificate->short_code}";
        Http::assertSent(fn (Request $r) => $r['text'] === $expected);
        $this->assertSame(1, SmsMessage::firstOrFail()->parts);
    }

    public function test_manual_sms_for_unsigned_guvohnoma_message(): void
    {
        Http::fake();
        $certificate = $this->guvohnoma();
        Sanctum::actingAs($this->makeUser());

        $this->postJson("/api/certificates/{$certificate->id}/sms")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Guvohnoma hali imzolanmagan');
    }
}
