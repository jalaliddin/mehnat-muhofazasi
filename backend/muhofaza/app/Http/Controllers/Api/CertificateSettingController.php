<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CertificateSetting;
use App\Support\OrgScope;
use Illuminate\Http\Request;

/**
 * Har tashkilotning o'z sertifikat sozlamasi. Operator — faqat o'z tashkilotiniki;
 * admin tashkilotni `organization_id` orqali tanlaydi.
 */
class CertificateSettingController extends Controller
{
    public function show(Request $request)
    {
        return response()->json(CertificateSetting::forOrganization($this->organizationId($request)));
    }

    public function update(Request $request)
    {
        $rules = array_fill_keys(CertificateSetting::FIELDS, 'nullable|string|max:255');
        $data = $request->validate($rules + ['organization_id' => 'nullable|integer|exists:organizations,id']);

        $settings = CertificateSetting::forOrganization($this->organizationId($request));
        $settings->update(collect($data)->only(CertificateSetting::FIELDS)->all());

        return response()->json($settings);
    }

    private function organizationId(Request $request): int
    {
        $requested = $request->validate(['organization_id' => 'nullable|integer|exists:organizations,id'])['organization_id'] ?? null;

        return OrgScope::resolveForCreate($request->user(), $requested ? (int) $requested : null);
    }
}
