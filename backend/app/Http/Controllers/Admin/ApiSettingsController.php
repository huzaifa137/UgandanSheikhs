<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminSettings;
use App\Services\SettingsSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Admin settings on the server (Step 4c-3b). Everyone signed in can READ (the UI needs timeouts and limits); super admins WRITE (moderators: the moderation rules only). */
class ApiSettingsController extends Controller
{
    private function me(): User
    {
        $u = Auth::user();
        abort_unless($u && $u->status === 'Active', 401, 'Unauthenticated.');
        return $u;
    }

    public function index(): JsonResponse
    {
        $this->me();
        return response()->json(['settings' => AdminSettings::all()]);
    }

    public function update(Request $r, string $section): JsonResponse
    {
        $u = $this->me();
        abort_unless(in_array($section, SettingsSchema::sections(), true), 404, 'Unknown settings section.');
        // super admins change everything; moderators only the moderation rules (the Moderation page edits them)
        abort_unless($u->role === 'super_admin' || ($u->role === 'moderator' && $section === 'moderation'), 403, 'Only super admins can change settings.');
        $patch = $r->json()->all();
        try {
            $clean = DB::transaction(function () use ($section, $patch, $u) {
                $row = DB::table('admin_settings')->where('section', $section)->lockForUpdate()->first();
                $cur = $row ? (json_decode($row->value, true) ?: []) : [];
                $clean = SettingsSchema::clean($section, $patch, $cur);
                $now = now();
                if ($row) DB::table('admin_settings')->where('section', $section)->update(['value' => json_encode($clean), 'updated_by' => $u->id, 'updated_at' => $now]);
                else DB::table('admin_settings')->insert(['section' => $section, 'value' => json_encode($clean), 'updated_by' => $u->id, 'created_at' => $now, 'updated_at' => $now]);
                return $clean;
            });
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        AdminSettings::forget();
        return response()->json([$section => $clean]);
    }
}
