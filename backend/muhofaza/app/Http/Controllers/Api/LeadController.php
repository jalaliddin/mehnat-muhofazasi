<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Landing sahifadagi arizalar: yuborish ochiq, ko'rish va holatini o'zgartirish faqat admin.
 */
class LeadController extends Controller
{
    public function store(Request $request)
    {
        // Botlar uchun yashirin maydon: to'ldirilgan bo'lsa jim qabul qilinadi, lekin saqlanmaydi.
        if (filled($request->input('website'))) {
            return response()->json(['ok' => true], 201);
        }

        $data = $request->validate([
            'organization_name' => 'required|string|max:255',
            'contact_name'      => 'required|string|max:255',
            'phone'             => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,25}$/'],
            'email'             => 'nullable|email|max:255',
            'trainees_count'    => 'nullable|integer|min:1|max:1000000',
            'message'           => 'nullable|string|max:2000',
            'locale'            => 'nullable|in:uz,ru',
        ], [
            'organization_name.required' => 'Tashkilot nomini kiriting',
            'contact_name.required'      => 'Ismingizni kiriting',
            'phone.required'             => 'Telefon raqamini kiriting',
            'phone.regex'                => "Telefon raqami noto'g'ri",
            'phone.max'                  => "Telefon raqami noto'g'ri",
            'email.email'                => "Email manzili noto'g'ri",
            'trainees_count.integer'     => "O'quvchilar sonini raqam bilan kiriting",
            'trainees_count.min'         => "O'quvchilar sonini raqam bilan kiriting",
            'message.max'                => 'Izoh 2000 belgidan oshmasin',
            '*.max'                      => 'Matn juda uzun',
        ]);

        Lead::create($data + ['locale' => $data['locale'] ?? 'uz', 'ip' => $request->ip()]);

        return response()->json(['ok' => true], 201);
    }

    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', Rule::in(Lead::STATUSES)]]);

        $page = Lead::query()
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(min(max((int) $request->input('per_page', 25), 1), 100));

        return response()->json([
            'data'      => $page->items(),
            'meta'      => [
                'total'        => $page->total(),
                'current_page' => $page->currentPage(),
                'last_page'    => $page->lastPage(),
                'per_page'     => $page->perPage(),
            ],
            'new_count' => Lead::where('status', 'new')->count(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $lead = Lead::findOrFail($id);
        $lead->update($request->validate([
            'status' => ['required', Rule::in(Lead::STATUSES)],
            'note'   => 'nullable|string|max:2000',
        ]));

        return response()->json($lead);
    }
}
