<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Audit log on the server (Step 4c-3b). The admin app sends the entries it logs (batched, retried when offline);
 * the SERVER stamps who (name + role from the session) and refuses an invented time, so a signed-in person can never
 * write an entry in someone else's name. Only super admins can READ the log. Entries are append-only: there is no edit or delete.
 * Known limit: the wording (action/label/detail) comes from the admin app, so it is a record of what the app reported, not a tamper-proof ledger.
 */
class ApiAuditController extends Controller
{
    private function me(): User
    {
        $u = Auth::user();
        abort_unless($u && $u->status === 'Active', 401, 'Unauthenticated.');
        return $u;
    }

    private function cut($v, int $max): ?string
    {
        if (!is_string($v)) return null;
        $v = trim($v);
        return $v === '' ? null : (function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max));
    }

    public function store(Request $r): JsonResponse
    {
        $u = $this->me();
        $entries = $r->json('entries');
        abort_unless(is_array($entries) && count($entries) >= 1 && count($entries) <= 50, 422, 'Send 1 to 50 entries.');
        $now = now(); $saved = 0;
        foreach ($entries as $e) {
            if (!is_array($e)) continue;
            $action = $this->cut($e['action'] ?? null, 120);
            if ($action === null) continue;
            $at = isset($e['at']) && is_string($e['at']) ? strtotime($e['at']) : false;
            // the app's clock is believed only when it is plausible (up to 7 days old after being offline, never in the future)
            $when = ($at !== false && $at <= $now->timestamp + 300 && $at >= $now->timestamp - 7 * 86400) ? date('Y-m-d H:i:s', $at) : $now->format('Y-m-d H:i:s');
            $cid = $this->cut($e['id'] ?? null, 64);
            $row = ['client_id' => $cid, 'at' => $when, 'user_id' => $u->id, 'by' => $u->name, 'role' => $u->role, 'action' => $action, 'kind' => $this->cut($e['kind'] ?? null, 40),
                'item_id' => $this->cut($e['itemId'] ?? null, 96), 'label' => $this->cut($e['label'] ?? null, 255), 'detail' => $this->cut($e['detail'] ?? null, 2000)];
            $saved += DB::table('audit_logs')->insertOrIgnore($row);       // same client_id again = already stored, fine
        }
        return response()->json(['ok' => true, 'saved' => $saved]);
    }

    public function index(Request $r): JsonResponse
    {
        $u = $this->me();
        abort_unless($u->role === 'super_admin', 403, 'Only super admins can read the audit log.');
        $limit = max(1, min(2000, (int) $r->query('limit', 800)));
        $rows = DB::table('audit_logs')->orderByDesc('at')->orderByDesc('id')->limit($limit)->get()->map(fn ($x) => [
            'id' => $x->client_id ?: 'srv-' . $x->id, 'at' => \Carbon\Carbon::parse($x->at, 'UTC')->toIso8601String(), 'by' => $x->by, 'role' => $x->role ?: '', 'action' => $x->action,
            'kind' => $x->kind ?: '', 'itemId' => $x->item_id ?: '', 'label' => $x->label ?: '', 'detail' => $x->detail ?: '', 'undo' => null,
        ])->values();
        return response()->json(['audit' => $rows]);
    }
}
