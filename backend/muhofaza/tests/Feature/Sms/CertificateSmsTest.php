<?php

namespace Tests\Feature\Sms;

use App\Models\Certificate;
use App\Models\PeriodicExam;
use App\Models\SmsMessage;
use App\Services\CertificateSmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class CertificateSmsTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['services.smsxabarnoma.key' => 'sk_test', 'app.url' => 'https://mehnatmuhofazasi.uz']);
    }

    private function fakeGateway(): void
    {
        Http::fake(['*/sms/send' => Http::response(['id' => 'p1', 'status' => 'QUEUED', 'parts' => 1])]);
    }

    private function examFor(bool $smsEnabled = true): PeriodicExam
    {
        $org = $this->makeOrganization();
        $org->update(['sms_enabled' => $smsEnabled]);

        return $this->makeExam($org);
    }

    private function certificateFor(PeriodicExam $exam, ?string $phone = '90 123 45 67', array $attrs = []): Certificate
    {
        $employee = $this->makeEmployee($exam);
        $employee->update(['phone' => $phone]);

        return $this->makeCertificate($this->makeResult($exam, 'good', $employee), $attrs);
    }

    private function upload(Certificate $certificate): TestResponse
    {
        return $this->post(
            "/api/certificates/{$certificate->id}/signed",
            ['file' => UploadedFile::fake()->image('scan.png')],
            ['Accept' => 'application/json'],
        );
    }

    private function sms(Certificate $certificate, string $status): SmsMessage
    {
        return SmsMessage::create([
            'organization_id' => $certificate->organization_id,
            'certificate_id'  => $certificate->id,
            'phone'           => '998901234567',
            'text'            => 'Avvalgi',
            'status'          => $status,
        ]);
    }

    public function test_first_signed_upload_sends_sms(): void
    {
        $this->fakeGateway();
        $certificate = $this->certificateFor($this->examFor());
        Sanctum::actingAs($this->makeUser());

        $this->upload($certificate)
            ->assertOk()
            ->assertJsonPath('status', 'signed')
            ->assertJsonPath('latest_sms.status', 'pending');

        $certificate->refresh();
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{8}$/', $certificate->short_code);

        $expected = "Tabriklaymiz, Aliyev Vali! Imtihondan muvaffaqiyatli o'tdingiz, sertifikatingiz tayyor: https://mehnatmuhofazasi.uz/s/{$certificate->short_code}";
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['phone'] === '998901234567' && $r['text'] === $expected);

        $sms = $certificate->latestSms;
        $this->assertSame('queued', $sms->status);
        $this->assertSame('p1', $sms->provider_id);
        $this->assertSame(1, $sms->parts);
        $this->assertNotNull($sms->sent_at);
        $this->assertSame($expected, $sms->text);
    }

    public function test_no_sms_when_organization_disabled(): void
    {
        $this->fakeGateway();
        $certificate = $this->certificateFor($this->examFor(false));
        Sanctum::actingAs($this->makeUser());

        $this->upload($certificate)->assertOk()->assertJsonPath('latest_sms', null);

        Http::assertNothingSent();
        $this->assertSame(0, SmsMessage::count());
    }

    public function test_replacing_signed_file_does_not_resend(): void
    {
        $this->fakeGateway();
        $certificate = $this->certificateFor($this->examFor());
        Sanctum::actingAs($this->makeUser());

        $this->upload($certificate)->assertOk();
        $this->upload($certificate)->assertOk();

        Http::assertSentCount(1);
        $this->assertSame(1, SmsMessage::count());
    }

    public function test_missing_phone_is_skipped(): void
    {
        $this->fakeGateway();
        $certificate = $this->certificateFor($this->examFor(), null);
        Sanctum::actingAs($this->makeUser());

        $this->upload($certificate)
            ->assertOk()
            ->assertJsonPath('latest_sms.status', 'skipped')
            ->assertJsonPath('latest_sms.error', "Telefon raqami yo'q");

        Http::assertNothingSent();
    }

    public function test_invalid_phone_is_skipped(): void
    {
        $this->fakeGateway();
        $certificate = $this->certificateFor($this->examFor(), '90 123 45 67, 91 234 56 78');
        Sanctum::actingAs($this->makeUser());

        $this->upload($certificate)
            ->assertOk()
            ->assertJsonPath('latest_sms.status', 'skipped')
            ->assertJsonPath('latest_sms.error', "Telefon raqami noto'g'ri");

        Http::assertNothingSent();
    }

    public function test_normalize_phone(): void
    {
        $this->assertSame('998901234567', CertificateSmsService::normalizePhone('+998 (90) 123-45-67'));
        $this->assertSame('998901234567', CertificateSmsService::normalizePhone('901234567'));
        $this->assertSame('998901234567', CertificateSmsService::normalizePhone('998901234567'));
        $this->assertNull(CertificateSmsService::normalizePhone('12345'));
        $this->assertNull(CertificateSmsService::normalizePhone('701234567890'));
        $this->assertNull(CertificateSmsService::normalizePhone(''));
        $this->assertNull(CertificateSmsService::normalizePhone(null));
    }

    public function test_sms_name_variants(): void
    {
        $exam = $this->examFor();

        $full = $this->certificateFor($exam);
        $this->assertSame('Aliyev Vali', CertificateSmsService::smsName($full));

        $single = $this->certificateFor($exam);
        $single->update(['data' => array_merge($single->data, ['full_name' => 'Vali'])]);
        $this->assertSame('Vali', CertificateSmsService::smsName($single->fresh()));

        $empty = $this->certificateFor($exam);
        $empty->update(['data' => array_merge($empty->data, ['full_name' => ''])]);
        $empty->employee->update(['full_name' => "Karimova  Mo‘tabar"]);
        $this->assertSame("Karimova Mo'tabar", CertificateSmsService::smsName($empty->fresh()));
    }

    public function test_gateway_down_does_not_break_upload(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $certificate = $this->certificateFor($this->examFor());
        Sanctum::actingAs($this->makeUser());

        $this->upload($certificate)->assertOk()->assertJsonPath('status', 'signed');

        $sms = $certificate->fresh()->latestSms;
        $this->assertSame('failed', $sms->status);
        $this->assertSame("SMS xizmatiga ulanib bo'lmadi", $sms->error);
    }

    public function test_manual_send_requires_signed_certificate(): void
    {
        $this->fakeGateway();
        $certificate = $this->certificateFor($this->examFor());
        Sanctum::actingAs($this->makeUser());

        $this->postJson("/api/certificates/{$certificate->id}/sms")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Sertifikat hali imzolanmagan');
    }

    public function test_manual_send_requires_enabled_organization(): void
    {
        $this->fakeGateway();
        $certificate = $this->certificateFor($this->examFor(false), attrs: ['signed_path' => 'certificates/signed/x.png']);
        Sanctum::actingAs($this->makeUser());

        $this->postJson("/api/certificates/{$certificate->id}/sms")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Bu tashkilot uchun SMS xizmati yoqilmagan');
    }

    public function test_manual_send_refuses_while_sent_or_in_progress(): void
    {
        $this->fakeGateway();
        $exam = $this->examFor();
        Sanctum::actingAs($this->makeUser());

        foreach (['delivered', 'pending', 'queued', 'sent'] as $status) {
            $certificate = $this->certificateFor($exam, attrs: ['signed_path' => 'certificates/signed/x.png']);
            $this->sms($certificate, $status);

            $this->postJson("/api/certificates/{$certificate->id}/sms")
                ->assertStatus(422)
                ->assertJsonPath('message', 'SMS allaqachon yuborilgan');
        }

        Http::assertNothingSent();
    }

    public function test_manual_send_after_failure_creates_new_message(): void
    {
        $this->fakeGateway();
        $certificate = $this->certificateFor($this->examFor(), attrs: ['signed_path' => 'certificates/signed/x.png']);
        // Provayder rad etgan (provider_id bor) — natija aniq, yangi SMS yaratiladi.
        $old = $this->sms($certificate, 'failed');
        $old->update(['provider_id' => 'old-p']);
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->postJson("/api/certificates/{$certificate->id}/sms")
            ->assertOk()
            ->assertJsonPath('latest_sms.status', 'pending');

        $sms = $certificate->fresh()->latestSms;
        $this->assertNotSame($old->id, $sms->id);
        $this->assertSame('queued', $sms->status);
        $this->assertSame($user->id, $sms->sent_by);
        Http::assertSentCount(1);
    }

    public function test_manual_send_for_certificate_signed_before_sms_was_enabled(): void
    {
        $this->fakeGateway();
        $certificate = $this->certificateFor($this->examFor(), attrs: ['signed_path' => 'certificates/signed/x.png']);
        Sanctum::actingAs($this->makeUser());

        $this->postJson("/api/certificates/{$certificate->id}/sms")->assertOk();

        Http::assertSentCount(1);
    }

    public function test_manual_send_authorization(): void
    {
        $this->fakeGateway();
        $exam = $this->examFor();
        $certificate = $this->certificateFor($exam, attrs: ['signed_path' => 'certificates/signed/x.png']);

        Sanctum::actingAs($this->makeUser('operator', $this->makeOrganization()));
        $this->postJson("/api/certificates/{$certificate->id}/sms")->assertForbidden();

        Sanctum::actingAs($this->makeUser('auditor', $exam->organization));
        $this->postJson("/api/certificates/{$certificate->id}/sms")->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_index_includes_latest_sms_and_org_flag(): void
    {
        $certificate = $this->certificateFor($this->examFor(), attrs: ['signed_path' => 'certificates/signed/x.png']);
        $this->sms($certificate, 'failed');
        $this->sms($certificate, 'delivered');
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/certificates')
            ->assertOk()
            ->assertJsonPath('data.0.latest_sms.status', 'delivered')
            ->assertJsonPath('data.0.employee.organization.sms_enabled', true);
    }
}
