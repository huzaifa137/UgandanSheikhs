<?php

namespace App\Http\Controllers\Listener;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ListenerSession;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public static function profileRules(?User $user = null): array
    {
        $unique = fn (string $column) => "unique:users,$column".($user ? ",{$user->id}" : '');

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_]+$/', $unique('username')],
            'email' => ['required', 'email', 'max:191', $unique('email')],
        ];
    }

    public static function profileMessages(): array
    {
        return [
            'username.regex' => 'Use only letters, numbers and underscores.',
            'username.unique' => 'That username is taken.',
            'email.unique' => 'That e-mail already has an account.',
            'terms.accepted' => 'Please accept the terms to continue.',
        ];
    }

    public static function passwordRule(): PasswordRule
    {
        return PasswordRule::min(8);
    }

    public static function lowercase(Request $request): void
    {
        $request->merge([
            'username' => mb_strtolower(trim((string) $request->input('username'))),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        self::lowercase($request);
        $data = $request->validate(self::profileRules() + [
            'password' => ['required', 'string', 'max:200', 'confirmed', self::passwordRule()],
            'terms' => ['accepted'],
        ], self::profileMessages());

        $user = User::create($data);
        ListenerSession::start($request, $user, remember: true);
        $this->sendVerification($user);

        return response()->json(['redirect' => route('verify-email')]);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:191'],   // e-mail or username
            'password' => ['required', 'string', 'max:200'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $login = mb_strtolower(trim($data['email']));
        $user = User::where(str_contains($login, '@') ? 'email' : 'username', $login)->first();

        // Always check a hash, so the response time does not show whether the account exists.
        static $dummy;
        $hash = $user?->password ?? ($dummy ??= Hash::make('no-such-account'));

        if (! Hash::check($data['password'], $hash) || ! $user) {
            throw ValidationException::withMessages(['email' => 'Wrong e-mail, username or password.']);
        }
        if (! $user->isActive()) {
            throw ValidationException::withMessages(['email' => 'This account is suspended. Contact support.']);
        }

        ListenerSession::start($request, $user, (bool) ($data['remember'] ?? false));

        return response()->json(['redirect' => route($user->hasVerifiedEmail() ? 'home' : 'verify-email')]);
    }

    public function logout(Request $request): JsonResponse
    {
        ListenerSession::end($request);

        return response()->json(['redirect' => route('login')]);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->attributes->get('listener');

        if ($user->hasVerifiedEmail()) {
            return response()->json(['redirect' => route('home')]);
        }

        return $this->sendVerification($user)
            ? response()->json(['message' => 'Verification e-mail sent.'])
            : response()->json(['message' => 'The e-mail could not be sent. Please try again later.'], 503);
    }

    /** The link is signed and expires, so it also works in a browser where nobody is signed in. */
    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return $request->attributes->get('listener')?->is($user)
            ? redirect()->route('home', ['verified' => 1])
            : redirect()->route('login', ['verified' => 1]);
    }

    public function sendReset(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:191']]);

        try {
            Password::sendResetLink(['email' => mb_strtolower($data['email'])]);
        } catch (Throwable $e) {
            report($e);
        }

        // The same answer whether or not the account exists.
        return response()->json(['message' => 'If that e-mail has an account, a reset link is on its way.']);
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'max:200', 'confirmed', self::passwordRule()],
        ]);
        $data['email'] = mb_strtolower($data['email']);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->password = $password;
            // Opening the reset link proves the address is theirs.
            $user->email_verified_at ??= now();
            $user->save();
            ListenerSession::forgetAllDevices($user);
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['password' => 'This reset link is invalid or has expired. Ask for a new one.']);
        }

        return response()->json(['redirect' => route('login', ['reset' => 1])]);
    }

    private function sendVerification(User $user): bool
    {
        try {
            $user->sendEmailVerificationNotification();

            return true;
        } catch (Throwable $e) {
            report($e); // a mail problem must not lose the new account

            return false;
        }
    }
}
