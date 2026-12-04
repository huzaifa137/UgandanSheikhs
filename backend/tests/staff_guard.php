<?php
/* Run: php backend/tests/staff_guard.php   (no Laravel) — there is always at least one active super admin */
require __DIR__ . '/../app/Services/StaffGuard.php';
use App\Services\StaffGuard;
$fails = 0;
function ok(bool $c, string $m): void { global $fails; echo ($c ? 'PASS ' : 'FAIL ') . $m . PHP_EOL; if (!$c) $fails++; }
$one = [['id' => 1, 'role' => 'super_admin', 'status' => 'Active'], ['id' => 2, 'role' => 'editor', 'status' => 'Active']];
$two = [...$one, ['id' => 3, 'role' => 'super_admin', 'status' => 'Active']];
$offSuper = [...$one, ['id' => 3, 'role' => 'super_admin', 'status' => 'Disabled']];
ok(StaffGuard::leavesNoSuperAdmin($one, 1, 'editor', null) === true, 'demoting the only super admin is refused');
ok(StaffGuard::leavesNoSuperAdmin($one, 1, null, 'Disabled') === true, 'disabling the only super admin is refused');
ok(StaffGuard::leavesNoSuperAdmin($one, 1, null, null, true) === true, 'removing the only super admin is refused');
ok(StaffGuard::leavesNoSuperAdmin($two, 1, 'editor', null) === false, 'with a second active super admin, demoting the first is fine');
ok(StaffGuard::leavesNoSuperAdmin($two, 3, null, null, true) === false, 'removing one of two is fine');
ok(StaffGuard::leavesNoSuperAdmin($offSuper, 1, null, 'Disabled') === true, 'a DISABLED second super admin does not count');
ok(StaffGuard::leavesNoSuperAdmin($one, 2, 'moderator', 'Disabled') === false, 'changing someone else changes nothing');
ok(StaffGuard::leavesNoSuperAdmin($offSuper, 3, 'super_admin', 'Active') === false, 're-enabling a super admin is fine');
echo PHP_EOL . ($fails ? "$fails FAILED" : 'all passed') . PHP_EOL; exit($fails ? 1 : 0);
