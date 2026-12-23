<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Ro'yxatdan o'tkazuvchi faqat o'quvchilarni ro'yxatga oladi — ruxsat etilgan marshrutlardan
 * boshqa hamma himoyalangan API'lar unga yopiq.
 */
class DenyRegistrar
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->isRegistrar()) {
            return response()->json(['message' => "Ro'yxatdan o'tkazuvchi faqat o'quvchilarni ro'yxatga oladi"], 403);
        }

        return $next($request);
    }
}
