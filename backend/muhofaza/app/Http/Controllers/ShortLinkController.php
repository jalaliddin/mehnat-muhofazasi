<?php

namespace App\Http\Controllers;

use App\Models\Certificate;

/**
 * SMS dagi qisqa havola: /s/{code} → imzoli sertifikat (yoki tekshirish sahifasi).
 * Imzolanmagan PDF bu yerdan hech qachon berilmaydi.
 */
class ShortLinkController extends Controller
{
    public function __invoke(string $code)
    {
        $certificate = Certificate::where('short_code', $code)->first();

        if (! $certificate) {
            return response('Sertifikat topilmadi', 404)->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        $target = $certificate->signed_path
            ? "/api/public/certificates/{$certificate->public_code}/download"
            : "/sertifikat/{$certificate->public_code}";

        // So'rovdagi host emas, APP_URL: TLS tashqi proxy'da tugaydi, ichkarida Host/sxema boshqacha bo'lishi mumkin.
        return redirect()->away(rtrim((string) config('app.url'), '/').$target);
    }
}
