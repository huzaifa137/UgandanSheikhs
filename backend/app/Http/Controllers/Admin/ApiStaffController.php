<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StaffGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * JSON API behind the admin UI's "Staff & roles" page (artistcamp/admin/roles.html), Step 4c-3 (staff).
 * Super admins only, checked on EVERY request. There is no mail service yet, so a new account (or a reset) gets a random
 * temporary password that is returned ONCE for the super admin to hand over; the person then changes it themselves.
 * Rules: you cannot change your own role/status or remove yourself; there is always at least one active super admin;
 * a sheikh account needs a live sheikh; other roles have no sheikh.
 */
class ApiStaffController extends Controller
{
    private const ROLES = ['super_admin', 'editor', 'moderator', 'sheikh'];

    private function boss(): User
    {
        $u = Auth::user();
        abort_unless($u && $u->status === 'Active', 401, 'Unauthenticated.');
        abort_unless($u->role === 'super_admin', 403, 'Only super admins can manage staff.');
        return $u;
    }

    /** "usr-12" -> 12 (the UI's ids carry the prefix) */
    private function num(string $id): int
    {
        abort_unless(preg_match('/^usr-(\d+)$/', $id, $m) === 1, 404, 'No such staff member.');
        return (int) $m[1];
    }

    private function out(User $u): array
    {
        return ['id' => 'usr-' . $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'status' => $u->status,
            'sheikhId' => $u->sheikh_id, 'created' => optional($u->created_at)->toIso8601String()];
    }

    private function temp(): string { return Str::random(14); }

    private function rules(?int $ignore = null): array
    {
        $new = $ignore === null;
        return [
            'name' => ($new ? 'required' : 'sometimes|required') . '|string|min:3|max:100',
            'email' => [$new ? 'required' : 'sometimes', 'email', 'max:190', Rule::unique('users', 'email')->ignore($ignore)],
            'role' => [$new ? 'required' : 'sometimes', Rule::in(self::ROLES)],
            'status' => ['sometimes', Rule::in(['Active', 'Disabled'])],
            'sheikhId' => ['sometimes', 'nullable', 'string', 'max:96', Rule::exists('artists', 'id')->whereNull('deleted_at')],
        ];
    }

    public function index(): JsonResponse
    {
        $this->boss();
        return response()->json(['staff' => User::orderBy('name')->get()->map(fn ($u) => $this->out($u))->values()]);
    }

    public function store(Request $r): JsonResponse
    {
        $this->boss();
        $d = $r->validate($this->rules());
        abort_if($d['role'] === 'sheikh' && empty($d['sheikhId']), 422, 'Choose which sheikh this account is for.');
        $pw = $this->temp();
        $u = new User();
        $u->forceFill(['name' => $d['name'], 'email' => $d['email'], 'password' => Hash::make($pw), 'role' => $d['role'],
            'sheikh_id' => $d['role'] === 'sheikh' ? $d['sheikhId'] : null, 'status' => 'Active'])->save();
        return response()->json($this->out($u->refresh()) + ['tempPassword' => $pw], 201);
    }

    public function update(Request $r, string $id): JsonResponse
    {
        $me = $this->boss();
        $n = $this->num($id);
        $d = $r->validate($this->rules($n));

        $u = DB::transaction(function () use ($me, $n, $d) {
            $all = User::lockForUpdate()->get(['id', 'role', 'status'])->map(fn ($x) => $x->only(['id', 'role', 'status']))->all();
            $t = User::findOrFail($n);
            $role = $d['role'] ?? $t->role; $status = $d['status'] ?? $t->status;
            abort_if((int) $t->id === (int) $me->id && ($role !== $t->role || $status !== $t->status), 403, 'You cannot change your own role or status.');
            abort_if(StaffGuard::leavesNoSuperAdmin($all, $t->id, $role, $status), 409, 'There must be at least one active super admin.');
            $sheikh = $role === 'sheikh' ? (array_key_exists('sheikhId', $d) ? $d['sheikhId'] : $t->sheikh_id) : null;
            abort_if($role === 'sheikh' && empty($sheikh), 422, 'Choose which sheikh this account is for.');
            $set = array_intersect_key($d, ['name' => 1, 'email' => 1]) + ['role' => $role, 'status' => $status, 'sheikh_id' => $sheikh];
            $t->forceFill($set)->save();
            return $t;
        });
        return response()->json($this->out($u->refresh()));
    }

    public function destroy(string $id): JsonResponse
    {
        $me = $this->boss();
        $n = $this->num($id);
        DB::transaction(function () use ($me, $n) {
            $all = User::lockForUpdate()->get(['id', 'role', 'status'])->map(fn ($x) => $x->only(['id', 'role', 'status']))->all();
            $t = User::findOrFail($n);
            abort_if((int) $t->id === (int) $me->id, 403, 'You cannot remove your own account.');
            abort_if(StaffGuard::leavesNoSuperAdmin($all, $t->id, null, null, true), 409, 'There must be at least one active super admin.');
            $t->delete();
        });
        return response()->json(['ok' => true]);
    }

    /** a new random temporary password, shown once */
    public function resetPassword(string $id): JsonResponse
    {
        $this->boss();
        $t = User::findOrFail($this->num($id));
        $pw = $this->temp();
        $t->forceFill(['password' => Hash::make($pw)])->save();
        return response()->json(['ok' => true, 'tempPassword' => $pw]);
    }
}
