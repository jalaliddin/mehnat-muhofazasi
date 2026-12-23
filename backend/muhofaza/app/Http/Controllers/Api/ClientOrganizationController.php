<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientOrganization;
use App\Support\OrgScope;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientOrganizationController extends Controller
{
    private const DUPLICATE = 'Bu nomdagi tashkilot allaqachon bor';

    public function index(Request $request)
    {
        $query = ClientOrganization::with('organization:id,name')->withCount('employees')->orderBy('name');

        if ($request->filled('organization_id')) {
            $query->where('organization_id', $request->organization_id);
        }

        OrgScope::apply($query, $request->user());

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $request->validate(['organization_id' => 'nullable|integer|exists:organizations,id']);
        $orgId = OrgScope::resolveForCreate($request->user(), $request->integer('organization_id') ?: null);

        $data = $request->validate($this->rules($orgId), ['name.unique' => self::DUPLICATE]);
        $data['organization_id'] = $orgId;

        return response()->json(ClientOrganization::create($data)->loadCount('employees'), 201);
    }

    public function update(Request $request, $id)
    {
        $client = ClientOrganization::findOrFail($id);
        OrgScope::authorize($request->user(), $client->organization_id);

        $data = $request->validate($this->rules($client->organization_id, $client->id, true), ['name.unique' => self::DUPLICATE]);
        $client->update($data);

        return response()->json($client->loadCount('employees'));
    }

    public function destroy(Request $request, $id)
    {
        $client = ClientOrganization::findOrFail($id);
        OrgScope::authorize($request->user(), $client->organization_id);
        $client->delete();

        return response()->json(['message' => 'Deleted']);
    }

    private function rules(int $orgId, ?int $ignoreId = null, bool $partial = false): array
    {
        $unique = Rule::unique('client_organizations', 'name')->where('organization_id', $orgId);
        if ($ignoreId) {
            $unique->ignore($ignoreId);
        }

        return [
            'name'  => [$partial ? 'sometimes' : 'required', 'string', 'max:255', $unique],
            'inn'   => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:30',
        ];
    }
}
