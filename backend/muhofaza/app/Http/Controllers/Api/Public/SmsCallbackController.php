<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\SmsMessage;
use App\Services\SmsXabarnoma;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * smsxabarnoma.uz holat webhook'i. Provayder so'rovni imzolamaydi —
 * yo'ldagi maxfiy token (SmsXabarnoma::callbackToken) himoya qiladi.
 */
class SmsCallbackController extends Controller
{
    private const RANK = ['pending' => 0, 'queued' => 1, 'sent' => 2];
    private const FINAL_RANK = 3;

    public function __invoke(Request $request, string $token)
    {
        if (! hash_equals(SmsXabarnoma::callbackToken(), $token)) {
            return response()->json(['message' => "Ruxsat yo'q"], 403);
        }

        $providerId = $request->input('id');
        $sms = is_scalar($providerId) && $providerId !== ''
            ? SmsMessage::where('provider_id', (string) $providerId)->first()
            : null;

        // Noma'lum SMS: provayder qayta urinmasin.
        if (! $sms || in_array($sms->status, SmsMessage::FINAL, true)) {
            return response()->json(['ok' => true]);
        }

        $status = SmsXabarnoma::mapStatus(is_string($request->input('status')) ? $request->input('status') : null);

        if ($this->rank($status) < $this->rank($sms->status)) {
            return response()->json(['ok' => true]);
        }

        $update = ['status' => $status];

        if ($status === 'delivered') {
            $update['delivered_at'] = $this->time($request->input('deliveredAt')) ?? now();
        }

        if (in_array($status, ['failed', 'undelivered'], true) && $request->filled('error')) {
            $error = $request->input('error');
            $update['error'] = mb_substr(is_scalar($error) ? (string) $error : json_encode($error), 0, 255);
        }

        $sms->update($update);

        return response()->json(['ok' => true]);
    }

    private function rank(string $status): int
    {
        return self::RANK[$status] ?? self::FINAL_RANK;
    }

    private function time(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->setTimezone(config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }
}
