<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\ExamSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class ExamAccessController extends Controller
{
    /**
     * O'quvchi ID bilan testga kiradi: ID tokenga almashtiriladi.
     * Faqat noto'g'ri urinishlar sanaladi (butun sinf bitta IP orqali chiqishi mumkin).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => 'required|string|max:64']);

        $ip = $request->ip();
        $device = substr((string) $request->header('X-Device-Id', ''), 0, 64);
        $deviceKey = "exam-access:device:{$ip}|{$device}";
        $ipKey = "exam-access:ip:{$ip}";

        // Ikkala chegara ham to'lgan bo'lsa, uzoqrog'i aytiladi.
        $limits = [$deviceKey => 5, $ipKey => (int) config('proctoring.access_ip_limit')];
        $wait = null;

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $wait = max($wait ?? 0, RateLimiter::availableIn($key));
            }
        }

        if ($wait !== null) {
            $minutes = max(1, (int) ceil($wait / 60));

            return response()->json([
                'message' => "Ko'p marta noto'g'ri yozildi. {$minutes} daqiqadan keyin urinib ko'ring",
            ], 429);
        }

        $session = ExamSession::where('access_code', ExamSession::normalizeAccessCode($data['code']))->first();

        if (! $session) {
            RateLimiter::hit($deviceKey, 60);
            RateLimiter::hit($ipKey, 600);

            return response()->json(['message' => "ID topilmadi. Tekshirib, qayta yozing"], 404);
        }

        return response()->json(['token' => $session->token]);
    }
}
