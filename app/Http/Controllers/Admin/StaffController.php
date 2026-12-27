<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Staff & roles. Every route here is behind staff.page:roles (super admin only). */
class StaffController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $temporary = Str::password(14, symbols: false);

        $staff = Staff::create($data + ['password' => $temporary, 'status' => Staff::ACTIVE, 'must_change_password' => true]);

        $this->log($request, 'Added staff', $staff, "{$staff->roleLabel()} · {$staff->email}");

        return response()->json(['staff' => $staff->toClient(), 'password' => $temporary], 201);
    }

    public function update(Request $request, Staff $staff): JsonResponse
    {
        $data = $this->validated($request, $staff);

        DB::transaction(function () use ($request, $staff, $data) {
            if ($this->isMe($request, $staff) && ($data['role'] !== $staff->role || $data['status'] !== $staff->status)) {
                throw ValidationException::withMessages(['role' => "You can't change your own role or status."]);
            }
            if ($data['role'] !== Permissions::SUPER || $data['status'] !== Staff::ACTIVE) {
                $this->keepOneSuperAdmin($staff);
            }

            $before = "{$staff->roleLabel()}/{$staff->status}";
            $staff->update($data);
            $this->log($request, 'Edited staff', $staff, "$before → {$staff->roleLabel()}/{$staff->status}");
        });

        return response()->json(['staff' => $staff->toClient()]);
    }

    public function destroy(Request $request, Staff $staff): JsonResponse
    {
        DB::transaction(function () use ($request, $staff) {
            if ($this->isMe($request, $staff)) {
                throw ValidationException::withMessages(['staff' => "You can't remove your own account."]);
            }
            $this->keepOneSuperAdmin($staff);
            $this->log($request, 'Removed staff', $staff, "{$staff->roleLabel()} · {$staff->email}");
            $staff->delete();
        });

        return response()->json(['ok' => true]);
    }

    public function resetPassword(Request $request, Staff $staff): JsonResponse
    {
        if ($this->isMe($request, $staff)) {
            throw ValidationException::withMessages(['staff' => 'Use "Change password" for your own account.']);
        }

        $temporary = Str::password(14, symbols: false);
        $staff->update(['password' => $temporary, 'must_change_password' => true]);
        $this->log($request, 'Reset a staff password', $staff);

        return response()->json(['password' => $temporary]);
    }

    private function validated(Request $request, ?Staff $staff = null): array
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:191', Rule::unique('staff', 'email')->ignore($staff)],
            'role' => ['required', Rule::in(array_keys(Permissions::ROLES))],
            'sheikh_ref' => ['nullable', 'required_if:role,sheikh', 'string', 'max:100', Rule::when($request->input('role') === 'sheikh', [Rule::exists('sheikhs', 'code')])],
            'status' => [$staff ? 'required' : 'prohibited', Rule::in([Staff::ACTIVE, Staff::DISABLED])],
        ], [
            'email.unique' => 'Another staff member already uses this email.',
            'sheikh_ref.required_if' => 'Choose which sheikh this account is for.',
        ]);

        $data['sheikh_ref'] = $data['role'] === 'sheikh' ? $data['sheikh_ref'] : null;

        return $data;
    }

    private function keepOneSuperAdmin(Staff $staff): void
    {
        if ($staff->role !== Permissions::SUPER || ! $staff->isActive()) {
            return;
        }

        $others = Staff::where('role', Permissions::SUPER)->where('status', Staff::ACTIVE)
            ->whereKeyNot($staff->id)->lockForUpdate()->count();

        if ($others === 0) {
            throw ValidationException::withMessages(['role' => 'There must be at least one active super admin.']);
        }
    }

    private function isMe(Request $request, Staff $staff): bool
    {
        return $request->attributes->get('staff')->is($staff);
    }

    private function log(Request $request, string $action, Staff $target, string $detail = ''): void
    {
        AuditLog::record($request->attributes->get('staff'), $action, 'staff', $target->name, $detail, $target->id);
    }
}
