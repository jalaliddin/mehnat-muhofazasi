<?php

namespace Tests\Feature\Sms;

use App\Models\Certificate;
use App\Models\PeriodicExam;
use App\Models\SmsMessage;
use App\Services\CertificateSmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

/**
 * Yakuniy ko'rib chiqishda topilganlar: qayta yuborishda ikki marta to'lov,
 * osilib qolgan "pending", qisqa havola manzili, backtick, almashtirishdagi xabar.
 */
class SmsReviewFixesTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['services.smsxabarnoma.key' => 'sk_test', 'app.url' => 'https://mehnatmuhofazasi.uz']);
    }

    private function examFor(): PeriodicExam
    {
        $org = $this->makeOrganization();
        $org->update(['sms_enabled' => true]);

        return $this->makeExam($org);
    }

    private function certificateFor(PeriodicExam $exam, array $attrs = []): Certificate
    {
        $employee = $this->makeEmployee($exam);
        $employee->update(['phone' => '90 123 45 67']);

        return $this->makeCertificate($this->makeResult($exam, 'good', $employee), $attrs);
    }

    private function upload(Certificate $certificate)
    {
        return $this->post(
            "/api/certificates/{$certificate->id}/signed",
            ['file' => UploadedFile::fake()->image('scan.png')],
            ['Accept' => 'application/json'],
        );
    }

    public function test_each_message_gets_its_own_idempotency_key(): void
    {
        Http::fake(['*/sms/send' => Http::response(['id' => 'p1', 'status' => 'QUEUED', 'parts' => 1])]);
        $exam = $this->examFor();
        Sanctum::actingAs($this->makeUser());

        $this->upload($this->certificateFor($exam))->assertOk();
        $this->upload($this->certificateFor($exam))->assertOk();

        $keys = SmsMessage::pluck('idempotency_key')->all();
        $this->assertCount(2, array_unique(array_filter($keys)));
        foreach ($keys as $key) {
            Http::assertSent(fn (Request $r) => $r->hasHeader('Idempotency-Key', $key));
        }
    }

    public function test_resend_after_timeout_reuses_row_and_idempotency_key(): void
    {
        Http::fakeSequence('*/sms/send')
            ->pushFailedConnection('timeout')
            ->push(['id' => 'p1', 'status' => 'QUEUED', 'parts' => 1]);
        $certificate = $this->certificateFor($this->examFor());
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->upload($certificate)->assertOk();
        $first = $certificate->fresh()->latestSms;
        $this->assertSame('failed', $first->status);

        $this->postJson("/api/certificates/{$certificate->id}/sms")->assertOk();

        $this->assertSame(1, SmsMessage::count());
        $sms = $first->fresh();
        $this->assertSame('queued', $sms->status);
        $this->assertSame('p1', $sms->provider_id);
        $this->assertNull($sms->error);
        $this->assertSame($user->id, $sms->sent_by);
        $this->assertSame($first->idempotency_key, $sms->idempotency_key);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Idempotency-Key', $first->idempotency_key));
    }

    public function test_resend_with_changed_phone_creates_new_row(): void
    {
        Http::fakeSequence('*/sms/send')
            ->pushFailedConnection('timeout')
            ->push(['id' => 'p1', 'status' => 'QUEUED', 'parts' => 1]);
        $certificate = $this->certificateFor($this->examFor());
        Sanctum::actingAs($this->makeUser());

        $this->upload($certificate)->assertOk();
        $certificate->employee->update(['phone' => '91 234 56 78']);

        $this->postJson("/api/certificates/{$certificate->id}/sms")->assertOk();

        $this->assertSame(2, SmsMessage::count());
        $this->assertSame('998912345678', $certificate->fresh()->latestSms->phone);
    }

    public function test_stale_pending_can_be_resent_with_same_row(): void
    {
        Http::fake(['*/sms/send' => Http::response(['id' => 'p1', 'status' => 'QUEUED', 'parts' => 1])]);
        $certificate = $this->certificateFor($this->examFor(), ['signed_path' => 'certificates/signed/x.png']);
        $stuck = SmsMessage::create([
            'organization_id' => $certificate->organization_id,
            'certificate_id'  => $certificate->id,
            'phone'           => '998901234567',
            'text'            => 'Matn',
            'status'          => 'pending',
            'idempotency_key' => 'stuck-key',
        ]);
        SmsMessage::whereKey($stuck->id)->update(['updated_at' => now()->subMinutes(11)]);
        Sanctum::actingAs($this->makeUser());

        $this->postJson("/api/certificates/{$certificate->id}/sms")->assertOk();

        $this->assertSame(1, SmsMessage::count());
        $this->assertSame('queued', $stuck->fresh()->status);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Idempotency-Key', 'stuck-key'));
    }

    public function test_short_link_redirect_uses_app_url_not_request_host(): void
    {
        $certificate = $this->makeCertificate($this->makeResult($this->makeExam()), [
            'short_code'  => 'Ab3dE9K2',
            'signed_path' => 'certificates/signed/x.png',
        ]);

        $this->get('http://127.0.0.1:8090/s/Ab3dE9K2')
            ->assertStatus(302)
            ->assertHeader('Location', "https://mehnatmuhofazasi.uz/api/public/certificates/{$certificate->public_code}/download");
    }

    public function test_backtick_apostrophes_are_normalized(): void
    {
        $certificate = $this->certificateFor($this->examFor());
        $certificate->update(['data' => array_merge($certificate->data, ['full_name' => 'Qo`chqorov G´ayrat Ali o`g`li'])]);

        $this->assertSame("Qo'chqorov G'ayrat", CertificateSmsService::smsName($certificate->fresh()));
    }

    public function test_replacing_signed_file_does_not_report_new_sms(): void
    {
        Http::fake(['*/sms/send' => Http::response(['id' => 'p1', 'status' => 'QUEUED', 'parts' => 1])]);
        $certificate = $this->certificateFor($this->examFor());
        Sanctum::actingAs($this->makeUser());

        $this->upload($certificate)->assertOk()->assertJsonPath('new_sms.status', 'pending');
        $this->upload($certificate)->assertOk()->assertJsonPath('new_sms', null);
    }
}
