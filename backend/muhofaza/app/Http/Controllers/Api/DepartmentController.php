<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use App\Support\OrgScope;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Department::with('organization')->withCount('employees');

        if ($request->has('organization_id')) {
            $query->where('organization_id', $request->organization_id);
        }

        OrgScope::apply($query, $user);

        return response()->json($query->get());
    }

    public function show(Request $request, $id)
    {
        $department = Department::with('organization')->findOrFail($id);
        OrgScope::authorize($request->user(), $department->organization_id);

        return response()->json($department);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'organization_id' => 'nullable|exists:organizations,id',
            'name'            => 'required|string|max:255',
        ]);
        $data['organization_id'] = OrgScope::resolveForCreate($request->user(), $data['organization_id'] ?? null);

        $department = Department::create($data);

        return response()->json($department->load('organization'), 201);
    }

    public function update(Request $request, $id)
    {
        $department = Department::findOrFail($id);
        OrgScope::authorize($request->user(), $department->organization_id);

        $data = $request->validate([
            'organization_id' => 'sometimes|exists:organizations,id',
            'name'            => 'sometimes|string|max:255',
        ]);
        if (isset($data['organization_id'])) {
            OrgScope::authorize($request->user(), (int) $data['organization_id']);
            OrgScope::assertUnchanged((int) $data['organization_id'], (int) $department->organization_id);
        }

        $department->update($data);

        return response()->json($department->load('organization'));
    }

    public function destroy(Request $request, $id)
    {
        $department = Department::findOrFail($id);
        OrgScope::authorize($request->user(), $department->organization_id);
        $department->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
