<?php

namespace App\Jobs;

use App\Models\SmsMessage;
use App\Services\CertificateSmsService;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SMS ni javob yuborilgandan keyin (dispatchAfterResponse) jo'natadi — yuklash kutmaydi.
 * Javob allaqachon ketgani uchun istisno tashqariga chiqarilmaydi.
 */
class SendSmsMessage
{
    use Dispatchable;

    public function __construct(public int $smsMessageId)
    {
    }

    public function handle(CertificateSmsService $service): void
    {
        $sms = SmsMessage::find($this->smsMessageId);

        if (! $sms) {
            return;
        }

        try {
            $service->deliver($sms);
        } catch (Throwable $e) {
            Log::error('SMS yuborishda kutilmagan xato', ['sms_message_id' => $sms->id, 'error' => $e->getMessage()]);
            $sms->update(['status' => 'failed', 'error' => 'SMS yuborishda kutilmagan xato']);
        }
    }
}
