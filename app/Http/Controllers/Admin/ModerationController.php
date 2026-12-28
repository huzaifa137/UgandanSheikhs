<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AuditLog, BannedWord, User};
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ModerationController extends Controller
{
    /** Suspend or reinstate a listener. A suspended one is signed out on their next request. */
    public function listener(Request $request, User $user)
    {
        $staff = $this->staff($request, 'users.suspend');
        $user->update($request->validate(['status' => ['required', Rule::in(['Active', User::SUSPENDED])]]));
        AuditLog::record($staff, $user->status === 'Active' ? 'Reinstated' : 'Suspended', 'user', $user->name, '', $user->id);

        return response()->json(['ok' => true]);
    }

    public function destroyListener(Request $request, User $user)
    {
        $staff = $this->staff($request, 'users.delete');
        AuditLog::record($staff, 'Deleted forever', 'user', $user->name, '', $user->id);
        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $user->delete();

        return response()->json(['ok' => true]);
    }

    public function word(Request $request)
    {
        $staff = $this->staff($request, 'comments.moderate');
        $word = mb_strtolower(trim($request->validate(['word' => ['required', 'string', 'max:100']])['word']));
        $request->isMethod('delete') ? BannedWord::where('word', $word)->delete() : BannedWord::firstOrCreate(['word' => $word]);
        AuditLog::record($staff, $request->isMethod('delete') ? 'Removed banned word' : 'Added banned word', 'moderation', $word);

        return response()->json(['ok' => true]);
    }

    private function staff(Request $request, string $ability)
    {
        $staff = $request->attributes->get('staff');
        abort_unless(Permissions::can($staff->role, $ability), 403);

        return $staff;
    }
}
