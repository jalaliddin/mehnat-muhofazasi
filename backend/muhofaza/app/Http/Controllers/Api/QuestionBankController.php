<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamSessionQuestion;
use App\Models\QuestionBank;
use App\Support\OrgScope;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuestionBankController extends Controller
{
    private const MESSAGES = [
        'name.required' => 'Baza nomi kiritilishi shart',
        'name.unique'   => 'Bu nomdagi baza allaqachon mavjud',
    ];

    public function index(Request $request)
    {
        $query = OrgScope::apply($this->query(), $request->user());
        if ($request->filled('organization_id')) {
            $query->where('organization_id', $request->organization_id);
        }

        return response()->json(
            $query->orderBy('name')->get()->map(fn (QuestionBank $bank) => $this->present($bank))
        );
    }

    public function show(Request $request, $id)
    {
        $bank = $this->query()->findOrFail($id);
        OrgScope::authorize($request->user(), $bank->organization_id);

        return response()->json($this->present($bank));
    }

    public function store(Request $request)
    {
        $orgId = OrgScope::resolveForCreate($request->user(), $request->integer('organization_id') ?: null);
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255', Rule::unique('question_banks', 'name')->where('organization_id', $orgId)],
            'description' => 'nullable|string',
        ], self::MESSAGES);
        $data['organization_id'] = $orgId;

        $bank = QuestionBank::create($data);

        return response()->json($this->present($this->query()->findOrFail($bank->id)), 201);
    }

    public function update(Request $request, $id)
    {
        $bank = QuestionBank::findOrFail($id);
        OrgScope::authorize($request->user(), $bank->organization_id);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255', Rule::unique('question_banks', 'name')->where('organization_id', $bank->organization_id)->ignore($bank->id)],
            'description' => 'nullable|string',
        ], self::MESSAGES);

        $bank->update($data);

        return response()->json($this->present($this->query()->findOrFail($bank->id)));
    }

    public function destroy(Request $request, $id)
    {
        $bank = QuestionBank::with('examTypes:id,name')->findOrFail($id);
        OrgScope::authorize($request->user(), $bank->organization_id);
        if ($bank->examTypes->isNotEmpty()) {
            return response()->json([
                'message' => 'Baza testlarda ishlatilmoqda: '.$bank->examTypes->pluck('name')->implode(', '),
            ], 422);
        }

        $usedInHistory = ExamSessionQuestion::whereIn('question_id', $bank->questions()->select('id'))->exists();
        if ($usedInHistory) {
            return response()->json([
                'message' => "Bazadagi savollar o'tgan testlarda ishlatilgan — o'chirib bo'lmaydi",
            ], 422);
        }

        $bank->delete(); // savollari DB cascade bilan o'chadi

        return response()->json(['message' => "O'chirildi"]);
    }

    private function query()
    {
        return QuestionBank::withCount('questions')->with(['examTypes:id,name', 'organization:id,name,code']);
    }

    private function present(QuestionBank $bank): array
    {
        return [
            'id'              => $bank->id,
            'name'            => $bank->name,
            'description'     => $bank->description,
            'organization_id' => $bank->organization_id,
            'organization'    => $bank->organization ? [
                'id'   => $bank->organization->id,
                'name' => $bank->organization->name,
                'code' => $bank->organization->code,
            ] : null,
            'questions_count' => $bank->questions_count,
            'exam_types'      => $bank->examTypes->map(fn ($type) => [
                'id'             => $type->id,
                'name'           => $type->name,
                'question_count' => $type->pivot->question_count,
            ])->values(),
        ];
    }
}
