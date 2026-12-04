<?php

namespace App\Services;

/**
 * The one rule that must hold whatever the staff screen does: there is ALWAYS at least one active super admin,
 * otherwise nobody can manage staff or settings any more. Plain PHP so `php backend/tests/staff_guard.php` can check it.
 */
final class StaffGuard
{
    /**
     * Would this change leave the system without an active super admin?
     * @param array<int,array{id:string|int,role:string,status:string}> $users  ALL staff rows as they are now
     * @param string|null $newRole   the target's role after the change (null = unchanged)
     * @param string|null $newStatus the target's status after the change (null = unchanged)
     * @param bool        $deleting  the target is being removed
     */
    public static function leavesNoSuperAdmin(array $users, string|int $targetId, ?string $newRole, ?string $newStatus, bool $deleting = false): bool
    {
        foreach ($users as $u) {
            $role = $u['role']; $status = $u['status'];
            if ((string) $u['id'] === (string) $targetId) {
                if ($deleting) continue;
                $role = $newRole ?? $role; $status = $newStatus ?? $status;
            }
            if ($role === 'super_admin' && $status === 'Active') return false;
        }
        return true;
    }
}
