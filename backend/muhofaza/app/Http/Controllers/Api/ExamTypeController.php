<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamType;
use App\Support\OrgScope;
use Illuminate\Http\Request;

class ExamTypeController extends Controller
{
    public function index(Request $request)
    {
        $query = OrgScope::apply(ExamType::with(['questionBanks', 'organization:id,name']), $request->user());
        if ($request->filled('organization_id')) {
            $query->where('organization_id', $request->organization_id);
        }

        return response()->json($query->get()->map(function ($t) {
            $arr = $t->toArray();
            unset($arr['question_banks']);
            $arr['question_total'] = $t->questionTotal();
            $arr['exam_month_name'] = $this->getMonthName($t->exam_month);
            return $arr;
        }));
    }

    public function show(Request $request, $id)
    {
        $examType = ExamType::with('organization:id,name')->findOrFail($id);
        OrgScope::authorize($request->user(), $examType->organization_id);
        $type = $examType->toArray();
        $type['exam_month_name'] = $this->getMonthName($examType->exam_month);
        return response()->json($type);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'description'      => 'nullable|string',
            'frequency_months' => 'required|integer|min:1',
            'exam_month'       => 'nullable|integer|min:1|max:12',
            'exam_month_note'  => 'nullable|string|max:255',
            'program_name'     => 'nullable|string|max:255',
            'proctoring'       => 'sometimes|in:none,screen,screen_camera',
        ]);
        $data['organization_id'] = OrgScope::resolveForCreate($request->user(), $request->integer('organization_id') ?: null);

        $examType = ExamType::create($data)->load('organization:id,name');
        $type = $examType->toArray();
        $type['exam_month_name'] = $this->getMonthName($examType->exam_month);
        return response()->json($type, 201);
    }

    public function update(Request $request, $id)
    {
        $examType = ExamType::findOrFail($id);
        OrgScope::authorize($request->user(), $examType->organization_id);

        $data = $request->validate([
            'name'             => 'sometimes|string|max:255',
            'description'      => 'nullable|string',
            'frequency_months' => 'sometimes|integer|min:1',
            'exam_month'       => 'nullable|integer|min:1|max:12',
            'exam_month_note'  => 'nullable|string|max:255',
            'duration_minutes' => 'sometimes|integer|min:1|max:600',
            'passing_score'    => 'sometimes|integer|min:1|max:100',
            'program_name'     => 'nullable|string|max:255',
            'proctoring'       => 'sometimes|in:none,screen,screen_camera',
        ]);

        $examType->update($data);

        $type = $examType->toArray();
        $type['exam_month_name'] = $this->getMonthName($examType->exam_month);
        return response()->json($type);
    }

    public function destroy(Request $request, $id)
    {
        $examType = ExamType::findOrFail($id);
        OrgScope::authorize($request->user(), $examType->organization_id);

        // Tur o'chirilsa uning barcha davriy imtihonlari, natijalari va sertifikatlari ham o'chib ketardi.
        $inUse = $examType->periodicExams()->count();
        if ($inUse > 0) {
            return response()->json(['message' => "Bu turda {$inUse} ta davriy imtihon bor. Avval ularni o'chiring."], 422);
        }

        $examType->delete();

        return response()->json(['message' => 'Deleted']);
    }

    public function byMonth(Request $request)
    {
        $month = $request->validate(['month' => 'required|integer|min:1|max:12'])['month'];
        return response()->json(OrgScope::apply(ExamType::where('exam_month', $month), $request->user())->get());
    }

    public function calendar(Request $request)
    {
        $months = [
            1=>'Yanvar',2=>'Fevral',3=>'Mart',4=>'Aprel',
            5=>'May',6=>'Iyun',7=>'Iyul',8=>'Avgust',
            9=>'Sentabr',10=>'Oktabr',11=>'Noyabr',12=>'Dekabr'
        ];
        $all = OrgScope::apply(ExamType::query(), $request->user())->get();
        $calendar = [];
        foreach (range(1,12) as $m) {
            $calendar[$m] = [
                'month_name' => $months[$m],
                'exam_types' => $all->where('exam_month', $m)->values(),
            ];
        }
        $calendar['null'] = [
            'month_name' => 'Belgilanmagan',
            'exam_types' => $all->whereNull('exam_month')->values(),
        ];
        return response()->json(['calendar' => $calendar]);
    }

    private function getMonthName(?int $month): ?string
    {
        if (!$month) return null;
        $months = [
            1=>'Yanvar',2=>'Fevral',3=>'Mart',4=>'Aprel',
            5=>'May',6=>'Iyun',7=>'Iyul',8=>'Avgust',
            9=>'Sentabr',10=>'Oktabr',11=>'Noyabr',12=>'Dekabr'
        ];
        return $months[$month] ?? null;
    }
}
