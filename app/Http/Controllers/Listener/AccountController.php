<?php

namespace App\Http\Controllers\Listener;

use App\Http\Controllers\Controller;
use App\Support\ListenerSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

class AccountController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->attributes->get('listener');
        AuthController::lowercase($request);

        $data = $request->validate(AuthController::profileRules($user) + [
            'password' => ['nullable', 'string', 'max:200', 'confirmed', AuthController::passwordRule()],
            'current_password' => ['nullable', 'string', 'max:200'],
        ], AuthController::profileMessages());

        $newEmail = $data['email'] !== $user->email;
        $newPassword = filled($data['password'] ?? null);

        if ($newEmail || $newPassword) {
            $this->confirmPassword($request);
        }

        $remembered = $request->hasCookie(ListenerSession::COOKIE);
        $user->fill(['name' => $data['name'], 'username' => $data['username'], 'email' => $data['email']]);
        if ($newPassword) {
            $user->password = $data['password'];
        }
        if ($newEmail) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($newPassword) {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            ListenerSession::forgetAllDevices($user);
            ListenerSession::start($request, $user, $remembered);
        }

        if ($newEmail) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (Throwable $e) {
                report($e);
            }

            return response()->json(['redirect' => route('verify-email')]);
        }

        return response()->json(['message' => 'Account details saved.', 'reload' => true, 'token' => csrf_token()]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->attributes->get('listener');
        $this->confirmPassword($request);

        DB::transaction(function () use ($user) {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete(); // remember tokens go with it
        });

        ListenerSession::end($request);
        Cookie::queue(Cookie::forget(ListenerSession::COOKIE));

        return response()->json(['redirect' => route('delete-account', ['deleted' => 1])]);
    }

    private function confirmPassword(Request $request): void
    {
        if (! Hash::check((string) $request->input('current_password'), $request->attributes->get('listener')->password)) {
            throw ValidationException::withMessages(['current_password' => 'Enter your current password.']);
        }
    }
}
