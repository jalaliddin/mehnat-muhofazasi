<?php

namespace Tests\Feature\Sms;

use App\Models\SmsMessage;
use App\Services\SmsXabarnoma;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class SmsCallbackTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function message(string $status = 'queued', bool $withCertificate = true): SmsMessage
    {
        $exam = $this->makeExam();
        $certificate = $withCertificate ? $this->makeCertificate($this->makeResult($exam)) : null;

        return SmsMessage::create([
            'organization_id' => $exam->organization_id,
            'certificate_id'  => $certificate?->id,
            'phone'           => '998901234567',
            'text'            => 'Matn',
            'status'          => $status,
            'provider_id'     => 'p1',
        ]);
    }

    private function postCallback(array $payload, ?string $token = null)
    {
        $token ??= SmsXabarnoma::callbackToken();

        return $this->postJson("/api/public/sms/callback/{$token}", $payload);
    }

    public function test_valid_callback_updates_status(): void
    {
        $sms = $this->message();

        $this->postCallback(['id' => 'p1', 'status' => 'DELIVERED', 'deliveredAt' => '2026-12-23T10:15:09.000Z'])->assertOk();

        $sms->refresh();
        $this->assertSame('delivered', $sms->status);
        $this->assertNotNull($sms->delivered_at);
    }

    public function test_failed_callback_stores_error(): void
    {
        $sms = $this->message();

        $this->postCallback(['id' => 'p1', 'status' => 'FAILED', 'error' => 'Raqam mavjud emas'])->assertOk();

        $sms->refresh();
        $this->assertSame('failed', $sms->status);
        $this->assertSame('Raqam mavjud emas', $sms->error);
    }

    public function test_wrong_token_forbidden(): void
    {
        $sms = $this->message();

        $this->postCallback(['id' => 'p1', 'status' => 'DELIVERED'], str_repeat('a', 32))->assertForbidden();

        $this->assertSame('queued', $sms->fresh()->status);
    }

    public function test_unknown_id_returns_ok(): void
    {
        $sms = $this->message();

        $this->postCallback(['id' => 'zzz', 'status' => 'DELIVERED'])->assertOk();

        $this->assertSame('queued', $sms->fresh()->status);
    }

    public function test_final_status_is_not_downgraded(): void
    {
        $delivered = $this->message('delivered');
        $this->postCallback(['id' => 'p1', 'status' => 'SENT'])->assertOk();
        $this->assertSame('delivered', $delivered->fresh()->status);

        $delivered->update(['provider_id' => 'old']);
        $queued = $this->message('queued');
        $this->postCallback(['id' => 'p1', 'status' => 'SENT'])->assertOk();
        $this->assertSame('sent', $queued->fresh()->status);

        $this->postCallback(['id' => 'p1', 'status' => 'QUEUED'])->assertOk();
        $this->assertSame('sent', $queued->fresh()->status);
    }

    public function test_callback_works_after_certificate_deleted(): void
    {
        $sms = $this->message('sent', withCertificate: false);

        $this->postCallback(['id' => 'p1', 'status' => 'UNDELIVERED', 'error' => "Raqam o'chiq"])->assertOk();

        $sms->refresh();
        $this->assertSame('undelivered', $sms->status);
        $this->assertSame("Raqam o'chiq", $sms->error);
    }
}
