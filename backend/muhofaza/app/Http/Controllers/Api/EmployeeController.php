<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientOrganization;
use App\Models\Department;
use App\Models\Position;
use App\Models\Employee;
use App\Models\ExamResult;
use Illuminate\Http\Request;
use App\Services\EmployeePhoto;
use App\Support\OrgScope;
use Illuminate\Support\Facades\Storage;

class EmployeeController extends Controller
{
    private const RELATIONS = ['organization', 'department', 'clientOrganization', 'position'];

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Employee::with(self::RELATIONS);

        OrgScope::apply($query, $user);

        if ($request->has('organization_id')) {
            $query->where('organization_id', $request->organization_id);
        }

        if ($request->has('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('client_organization_id')) {
            $query->where('client_organization_id', $request->client_organization_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('personnel_number', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        return response()->json($query->get());
    }

    public function show(Request $request, $id)
    {
        $employee = Employee::with(self::RELATIONS)->findOrFail($id);
        OrgScope::authorize($request->user(), $employee->organization_id);

        return response()->json($employee);
    }

    public function photo(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);
        OrgScope::authorize($request->user(), $employee->organization_id);

        $disk = Storage::disk('local');

        if (! $employee->photo_path || ! $disk->exists($employee->photo_path)) {
            return response()->json(['message' => "Rasm yo'q"], 404);
        }

        return $disk->response($employee->photo_path, null, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store']);
    }

    public function storePhoto(Request $request, $id, EmployeePhoto $photos)
    {
        $employee = Employee::findOrFail($id);
        OrgScope::authorize($request->user(), $employee->organization_id);

        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        $warning = $photos->store($employee, $request->file('photo'));

        return $this->photoResponse($employee, $warning);
    }

    public function destroyPhoto(Request $request, $id, EmployeePhoto $photos)
    {
        $employee = Employee::findOrFail($id);
        OrgScope::authorize($request->user(), $employee->organization_id);

        $warning = $photos->delete($employee);

        return $this->photoResponse($employee, $warning);
    }

    /** Rasm saqlandi; `warning` — guvohnomani yangilab bo'lmagan bo'lsa. */
    private function photoResponse(Employee $employee, ?string $warning)
    {
        return response()->json($employee->fresh()->load(self::RELATIONS)->toArray() + ['warning' => $warning]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'organization_id'  => 'nullable|exists:organizations,id',
            'department_id'    => 'nullable|exists:departments,id',
            'client_organization_id' => 'nullable|exists:client_organizations,id',
            'position_id'      => 'required|exists:positions,id',
            'full_name'        => 'required|string|max:255',
            'personnel_number' => 'nullable|string|max:100',
            'phone'            => 'nullable|string|max:50',
            'hire_date'        => 'nullable|date',
            'is_active'        => 'boolean',
        ]);

        $data['organization_id'] = OrgScope::resolveForCreate($request->user(), $data['organization_id'] ?? null);
        $this->assertStructureBelongs($data['organization_id'], $data['department_id'] ?? null, (int) $data['position_id'], $data['client_organization_id'] ?? null);

        $employee = Employee::create($data);

        return response()->json($employee->load(self::RELATIONS), 201);
    }

    public function update(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);
        OrgScope::authorize($request->user(), $employee->organization_id);

        $data = $request->validate([
            'organization_id'  => 'sometimes|exists:organizations,id',
            'department_id'    => 'sometimes|nullable|exists:departments,id',
            'client_organization_id' => 'sometimes|nullable|exists:client_organizations,id',
            'position_id'      => 'sometimes|exists:positions,id',
            'full_name'        => 'sometimes|string|max:255',
            'personnel_number' => 'nullable|string|max:100',
            'phone'            => 'nullable|string|max:50',
            'hire_date'        => 'nullable|date',
            'is_active'        => 'boolean',
        ]);

        if (isset($data['organization_id'])) {
            OrgScope::authorize($request->user(), (int) $data['organization_id']);
            OrgScope::assertUnchanged((int) $data['organization_id'], (int) $employee->organization_id);
        }
        $this->assertStructureBelongs(
            (int) ($data['organization_id'] ?? $employee->organization_id),
            array_key_exists('department_id', $data) ? $data['department_id'] : $employee->department_id,
            (int) ($data['position_id'] ?? $employee->position_id),
            array_key_exists('client_organization_id', $data) ? $data['client_organization_id'] : $employee->client_organization_id,
        );

        $employee->update($data);

        return response()->json($employee->load(self::RELATIONS));
    }

    public function destroy(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);
        OrgScope::authorize($request->user(), $employee->organization_id);
        $employee->delete();

        return response()->json(['message' => 'Deleted']);
    }

    public function examHistory(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);
        OrgScope::authorize($request->user(), $employee->organization_id);

        $results = $employee->examResults()
            ->with(['periodicExam.examType', 'periodicExam.organization', 'order'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'employee' => $employee->load(self::RELATIONS),
            'results'  => $results,
        ]);
    }

    public function upcomingExams(Request $request, $id)
    {
        $employee = Employee::with(['organization'])->findOrFail($id);
        OrgScope::authorize($request->user(), $employee->organization_id);

        // Get all passed exam results for this employee, with periodic exam and exam type
        $results = ExamResult::with(['periodicExam.examType'])
            ->where('employee_id', $id)
            ->where('is_passed', true)
            ->orderByDesc('created_at')
            ->get();

        // Group by exam_type_id, keep only the latest result per exam type
        $latestByType = [];
        foreach ($results as $result) {
            $typeId = $result->periodicExam?->exam_type_id;
            if ($typeId && !isset($latestByType[$typeId])) {
                $latestByType[$typeId] = $result;
            }
        }

        $today = \Carbon\Carbon::today();
        $upcoming = [];

        foreach ($latestByType as $typeId => $result) {
            $exam = $result->periodicExam;
            if (!$exam) continue;

            $examType = $exam->examType;
            $lastExamDate = \Carbon\Carbon::parse($exam->exam_date);
            $nextExamDate = $lastExamDate->copy()->addMonths((int)$exam->frequency_months);
            $daysRemaining = $today->diffInDays($nextExamDate, false); // negative if overdue

            // Only include: overdue OR within 6 months (180 days)
            if ($daysRemaining > 180) continue;

            $status = 'normal';
            if ($daysRemaining < 0) $status = 'overdue';
            elseif ($daysRemaining <= 7) $status = 'urgent';
            elseif ($daysRemaining <= 30) $status = 'warning';

            $upcoming[] = [
                'exam_type' => $examType?->name ?? '-',
                'exam_type_id' => $typeId,
                'periodic_exam_id' => $exam->id,
                'last_exam_date' => $lastExamDate->format('d.m.Y'),
                'next_exam_date' => $nextExamDate->format('d.m.Y'),
                'next_exam_date_raw' => $nextExamDate->toDateString(),
                'days_remaining' => (int)$daysRemaining,
                'status' => $status,
                'last_grade' => $result->grade,
                'frequency_months' => $exam->frequency_months,
            ];
        }

        // Sort: overdue first, then by days_remaining ascending
        usort($upcoming, fn($a, $b) => $a['days_remaining'] <=> $b['days_remaining']);

        return response()->json([
            'employee_id' => $employee->id,
            'full_name' => $employee->full_name,
            'upcoming_exams' => $upcoming,
        ]);
    }

    /**
     * Xodimning bo'limi va lavozimi uning tashkilotiga tegishli bo'lishi shart.
     */
    private function assertStructureBelongs(int $organizationId, ?int $departmentId, int $positionId, ?int $clientOrganizationId = null): void
    {
        if ($departmentId) {
            OrgScope::assertSameOrganization('department_id', Department::whereKey($departmentId)->value('organization_id'), $organizationId, "Bo'lim xodim tashkilotiga tegishli emas");
        }
        if ($clientOrganizationId) {
            OrgScope::assertSameOrganization('client_organization_id', ClientOrganization::whereKey($clientOrganizationId)->value('organization_id'), $organizationId, "O'quvchi tashkiloti xodim tashkilotiga tegishli emas");
        }
        OrgScope::assertSameOrganization('position_id', Position::whereKey($positionId)->value('organization_id'), $organizationId, "Lavozim xodim tashkilotiga tegishli emas");
    }
}
