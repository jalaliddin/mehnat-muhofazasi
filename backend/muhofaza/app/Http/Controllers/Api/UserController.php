<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\OrgScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('organization');

        if ($this->isOperator($request)) {
            $query->where('role', 'registrar');
            OrgScope::apply($query, $request->user());
        }

        return response()->json($query->get());
    }

    public function show(Request $request, $id)
    {
        return response()->json($this->manageable($request, $id)->load('organization'));
    }

    public function store(Request $request)
    {
        $operator = $this->isOperator($request);

        if ($operator && $request->filled('role') && $request->input('role') !== 'registrar') {
            abort(403);
        }

        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'username'        => 'required|string|unique:users,username',
            'email'           => 'nullable|email|unique:users,email',
            'password'        => 'required|string|min:6',
            'role'            => $operator ? 'nullable' : 'required|in:admin,operator,auditor,registrar',
            'organization_id' => $operator ? 'nullable|integer' : 'nullable|exists:organizations,id|required_if:role,registrar',
            'is_active'       => 'boolean',
        ]);

        if ($operator) {
            $data['role'] = 'registrar';
            $data['organization_id'] = OrgScope::resolveForCreate($request->user(), $data['organization_id'] ?? null);
        }

        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        return response()->json($user->load('organization'), 201);
    }

    public function update(Request $request, $id)
    {
        $user = $this->manageable($request, $id);
        $operator = $this->isOperator($request);

        if ($operator && $request->filled('role') && $request->input('role') !== 'registrar') {
            abort(403);
        }

        $data = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'username'        => ['sometimes', 'string', Rule::unique('users', 'username')->ignore($user->id)],
            'email'           => ['sometimes', 'nullable', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password'        => 'nullable|string|min:6',
            'role'            => $operator ? 'sometimes|nullable' : 'sometimes|in:admin,operator,auditor,registrar',
            'organization_id' => $operator ? 'nullable|integer' : 'nullable|exists:organizations,id|required_if:role,registrar',
            'is_active'       => 'boolean',
        ]);

        if ($operator) {
            unset($data['role']);
            if (array_key_exists('organization_id', $data) && $data['organization_id'] !== null) {
                OrgScope::authorize($request->user(), (int) $data['organization_id']);
                OrgScope::assertUnchanged((int) $data['organization_id'], (int) $user->organization_id);
            }
            unset($data['organization_id']);
        }

        $self = $user->id === $request->user()->id;

        if ($self && array_key_exists('is_active', $data) && ! $data['is_active']) {
            throw ValidationException::withMessages(['is_active' => ["O'zingizni faolsizlantira olmaysiz"]]);
        }

        $revoke = !empty($data['password']) || (array_key_exists('is_active', $data) && !$data['is_active']);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        if ($revoke) {
            $tokens = $user->tokens();
            $current = $request->user()->currentAccessToken();
            if ($self && $current instanceof PersonalAccessToken) {
                $tokens->where('id', '!=', $current->id);
            }
            $tokens->delete();
        }

        return response()->json($user->load('organization'));
    }

    public function destroy(Request $request, $id)
    {
        $user = $this->manageable($request, $id);
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Deleted']);
    }

    private function isOperator(Request $request): bool
    {
        return $request->user()->role === 'operator';
    }

    /** Admin — har kim; operator — faqat o'z tashkilotidagi ro'yxatdan o'tkazuvchilar. */
    private function manageable(Request $request, $id): User
    {
        $user = User::findOrFail($id);

        if ($this->isOperator($request)) {
            if ($user->role !== 'registrar' || ! $request->user()->organization_id || ! $user->organization_id) {
                abort(403);
            }
            OrgScope::authorize($request->user(), (int) $user->organization_id);
        }

        return $user;
    }
}
