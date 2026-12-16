<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamSessionQuestion;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Support\OrgScope;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['question_bank_id' => 'required|exists:question_banks,id']);
        $this->authorizeBank($request, (int) $request->question_bank_id);

        return response()->json(
            Question::where('question_bank_id', $request->question_bank_id)->orderBy('id')->get()
        );
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $this->authorizeBank($request, (int) $data['question_bank_id']);

        $question = Question::create($data);

        return response()->json($question, 201);
    }

    public function update(Request $request, $id)
    {
        $question = Question::findOrFail($id);
        $this->authorizeBank($request, (int) $question->question_bank_id);

        $data = $this->validateData($request);
        $this->authorizeBank($request, (int) $data['question_bank_id']);
        $question->update($data);

        return response()->json($question);
    }

    public function destroy(Request $request, $id)
    {
        $question = Question::findOrFail($id);
        $this->authorizeBank($request, (int) $question->question_bank_id);

        if (ExamSessionQuestion::where('question_id', $question->id)->exists()) {
            return response()->json(['message' => "Bu savol o'tgan testlarda ishlatilgan — o'chirib bo'lmaydi"], 422);
        }

        $question->delete();
        return response()->json(['message' => 'Deleted']);
    }

    private function authorizeBank(Request $request, int $bankId): void
    {
        OrgScope::authorize($request->user(), QuestionBank::whereKey($bankId)->value('organization_id'));
    }

    private function validateData(Request $request): array
    {
        $data = $request->validate([
            'question_bank_id' => 'required|exists:question_banks,id',
            'question_text'  => 'required|string',
            'options'        => 'required|array|min:2',
            'options.*.key'  => 'required|string|size:1',
            'options.*.text' => 'required|string',
            'correct_option' => 'required|string|size:1',
            'points'         => 'nullable|integer|min:1|max:100',
        ]);

        $validKeys = array_column($data['options'], 'key');
        if (! in_array($data['correct_option'], $validKeys, true)) {
            abort(422, 'correct_option mavjud variantlardan biriga mos kelishi kerak');
        }

        $data['points'] = $data['points'] ?? 1;

        return $data;
    }
}
