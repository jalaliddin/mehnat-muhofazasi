<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Position;
use Illuminate\Http\Request;
use App\Support\OrgScope;

class PositionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Position::with('organization')->withCount('employees');

        if ($request->has('organization_id')) {
            $query->where('organization_id', $request->organization_id);
        }

        OrgScope::apply($query, $user);

        return response()->json($query->get());
    }

    public function show(Request $request, $id)
    {
        $position = Position::with('organization')->findOrFail($id);
        OrgScope::authorize($request->user(), $position->organization_id);

        return response()->json($position);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'organization_id' => 'nullable|exists:organizations,id',
            'name'            => 'required|string|max:255',
        ]);
        $data['organization_id'] = OrgScope::resolveForCreate($request->user(), $data['organization_id'] ?? null);

        $position = Position::create($data);

        return response()->json($position->load('organization'), 201);
    }

    public function update(Request $request, $id)
    {
        $position = Position::findOrFail($id);
        OrgScope::authorize($request->user(), $position->organization_id);

        $data = $request->validate([
            'organization_id' => 'sometimes|exists:organizations,id',
            'name'            => 'sometimes|string|max:255',
        ]);
        if (isset($data['organization_id'])) {
            OrgScope::authorize($request->user(), (int) $data['organization_id']);
            OrgScope::assertUnchanged((int) $data['organization_id'], (int) $position->organization_id);
        }

        $position->update($data);

        return response()->json($position->load('organization'));
    }

    public function destroy(Request $request, $id)
    {
        $position = Position::findOrFail($id);
        OrgScope::authorize($request->user(), $position->organization_id);

        // Lavozim xodimda majburiy: ishlatilayotgan lavozim o'chirilsa xodimlar ham o'chib ketardi.
        $inUse = $position->employees()->count();
        if ($inUse > 0) {
            return response()->json(['message' => "Bu lavozimda {$inUse} ta xodim bor. Avval ularni boshqa lavozimga o'tkazing."], 422);
        }

        $position->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
