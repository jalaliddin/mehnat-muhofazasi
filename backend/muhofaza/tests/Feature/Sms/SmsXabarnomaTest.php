<?php

namespace Tests\Feature\Sms;

use App\Services\SmsXabarnoma;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SmsXabarnomaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.smsxabarnoma.key' => 'sk_test', 'app.url' => 'https://mehnatmuhofazasi.uz']);
    }

    public function test_send_posts_expected_request(): void
    {
        Http::fake(['*/sms/send' => Http::response(['id' => 'abc', 'status' => 'QUEUED', 'parts' => 1])]);

        $result = app(SmsXabarnoma::class)->send('998901234567', 'Salom', 'k-1', 'sms-1');

        $this->assertTrue($result->ok);
        $this->assertSame('abc', $result->providerId);
        $this->assertSame('queued', $result->status);
        $this->assertSame(1, $result->parts);
        $this->assertNull($result->error);

        $token = SmsXabarnoma::callbackToken();
        Http::assertSent(fn (Request $r) => $r->url() === 'https://smsxabarnoma.uz/api/v1/sms/send'
            && $r->method() === 'POST'
            && $r->hasHeader('X-API-Key', 'sk_test')
            && $r->hasHeader('Idempotency-Key', 'k-1')
            && $r['phone'] === '998901234567'
            && $r['text'] === 'Salom'
            && $r['externalId'] === 'sms-1'
            && $r['callbackUrl'] === "https://mehnatmuhofazasi.uz/api/public/sms/callback/{$token}");
    }

    public function test_callback_url_omitted_without_https(): void
    {
        config(['app.url' => 'http://localhost']);
        Http::fake(['*/sms/send' => Http::response(['id' => 'abc', 'status' => 'QUEUED', 'parts' => 1])]);

        app(SmsXabarnoma::class)->send('998901234567', 'Salom', 'k-1', 'sms-1');

        $this->assertNull(SmsXabarnoma::callbackUrl());
        Http::assertSent(fn (Request $r) => ! array_key_exists('callbackUrl', $r->data()));
    }

    public function test_callback_token_is_stable_and_secret_derived(): void
    {
        $token = SmsXabarnoma::callbackToken();

        $this->assertSame(32, strlen($token));
        $this->assertSame($token, SmsXabarnoma::callbackToken());

        config(['app.key' => 'base64:'.base64_encode(str_repeat('x', 32))]);
        $this->assertNotSame($token, SmsXabarnoma::callbackToken());
    }

    public function test_missing_key_fails_without_request(): void
    {
        config(['services.smsxabarnoma.key' => '']);
        Http::fake();

        $result = app(SmsXabarnoma::class)->send('998901234567', 'Salom', 'k-1', 'sms-1');

        $this->assertFalse($result->ok);
        $this->assertSame('failed', $result->status);
        $this->assertSame('SMS API kaliti sozlanmagan', $result->error);
        Http::assertNothingSent();
    }

    public static function errorResponses(): array
    {
        return [
            'balans'      => [402, ['code' => 'INSUFFICIENT_BALANCE', 'message' => 'Balans yetarli emas'], 'SMS balansi yetarli emas'],
            'obuna'       => [402, ['code' => 'SUBSCRIPTION_UNPAID'], "SMS xizmati to'lovi o'tmagan"],
            'moderatsiya' => [400, ['code' => 'CONTENT_BLOCKED'], "SMS matni moderatsiyadan o'tmadi"],
            'blok'        => [403, ['error' => 'ACCOUNT_BLOCKED'], 'SMS hisobi bloklangan'],
            'kalit'       => [401, [], "SMS API kaliti noto'g'ri"],
            'server'      => [500, [], 'SMS xizmati xatosi (HTTP 500)'],
        ];
    }

    #[DataProvider('errorResponses')]
    public function test_error_codes_are_translated(int $status, array $body, string $message): void
    {
        Http::fake(['*/sms/send' => Http::response($body, $status)]);

        $result = app(SmsXabarnoma::class)->send('998901234567', 'Salom', 'k-1', 'sms-1');

        $this->assertFalse($result->ok);
        $this->assertSame('failed', $result->status);
        $this->assertSame($message, $result->error);
    }

    public function test_connection_error_fails(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $result = app(SmsXabarnoma::class)->send('998901234567', 'Salom', 'k-1', 'sms-1');

        $this->assertFalse($result->ok);
        $this->assertSame('failed', $result->status);
        $this->assertSame("SMS xizmatiga ulanib bo'lmadi", $result->error);
    }

    public function test_map_status(): void
    {
        $this->assertSame('queued', SmsXabarnoma::mapStatus('PENDING_REVIEW'));
        $this->assertSame('queued', SmsXabarnoma::mapStatus('QUEUED'));
        $this->assertSame('queued', SmsXabarnoma::mapStatus('ASSIGNED'));
        $this->assertSame('sent', SmsXabarnoma::mapStatus('SENT'));
        $this->assertSame('delivered', SmsXabarnoma::mapStatus('DELIVERED'));
        $this->assertSame('undelivered', SmsXabarnoma::mapStatus('UNDELIVERED'));
        $this->assertSame('failed', SmsXabarnoma::mapStatus('FAILED'));
        $this->assertSame('queued', SmsXabarnoma::mapStatus('NEW_THING'));
        $this->assertSame('queued', SmsXabarnoma::mapStatus(null));
    }
}
