<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ListenerSession;
use Database\Seeders\ListenerSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ListenerAuthTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $change = [])
    {
        return $this->postJson('/register', $change + [
            'name' => 'New Person', 'username' => 'New_Person', 'email' => 'New@Example.test',
            'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1', 'terms' => true,
        ]);
    }

    public function test_register_then_verify(): void
    {
        Notification::fake();

        $this->register()->assertOk()->assertJson(['redirect' => route('verify-email')])->assertCookie(ListenerSession::COOKIE);
        $user = User::sole();
        $this->assertSame(['new_person', 'new@example.test'], [$user->username, $user->email]);
        $this->get('/profile')->assertRedirect(route('verify-email'));

        $link = null;
        Notification::assertSentTo($user, VerifyEmail::class, function ($n) use ($user, &$link) {
            $link = $n->toMail($user)->actionUrl;

            return true;
        });
        $this->get($link.'x')->assertForbidden();
        $this->get($link)->assertRedirect(route('home', ['verified' => 1]));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/profile')->assertOk();
    }

    public function test_register_checks_its_fields(): void
    {
        $this->makeListener(['username' => 'taken', 'email' => 'taken@example.test']);

        $this->register(['username' => 'Taken', 'email' => 'TAKEN@example.test', 'password' => 'short', 'terms' => false])
            ->assertJsonValidationErrors(['username', 'email', 'password', 'terms']);
        $this->register(['username' => 'a@b.com'])->assertJsonValidationErrors('username');
    }

    public function test_sign_in_by_email_or_username_and_sign_out(): void
    {
        $user = $this->makeListener();

        foreach ([$user->email, strtoupper($user->username)] as $login) {
            $this->postJson('/login', ['email' => $login, 'password' => self::PASSWORD])->assertOk()->assertCookieMissing(ListenerSession::COOKIE);
            $this->assertSame($user->id, session(ListenerSession::ID));
            $this->postJson('/logout')->assertOk();
            $this->assertNull(session(ListenerSession::ID));
        }
    }

    public function test_wrong_and_suspended_sign_ins_are_refused(): void
    {
        $user = $this->makeListener(['status' => User::SUSPENDED]);

        $wrong = $this->postJson('/login', ['email' => $user->email, 'password' => 'nope'])->json('errors.email.0');
        $unknown = $this->postJson('/login', ['email' => 'nobody@example.test', 'password' => 'nope'])->json('errors.email.0');
        $this->assertSame($wrong, $unknown);

        $this->postJson('/login', ['email' => $user->email, 'password' => self::PASSWORD])->assertUnprocessable();
        $this->assertNull(session(ListenerSession::ID));
    }

    public function test_remember_me_signs_a_returning_device_in_and_can_be_revoked(): void
    {
        $user = $this->makeListener();
        $cookie = $this->postJson('/login', ['email' => $user->email, 'password' => self::PASSWORD, 'remember' => true])
            ->getCookie(ListenerSession::COOKIE)->getValue();
        $this->assertDatabaseMissing('listener_remember_tokens', ['token_hash' => explode('|', $cookie)[1]]);

        $this->flushSession();
        $this->withCredentials()->withCookie(ListenerSession::COOKIE, $cookie)->get('/profile')->assertOk();

        DB::table('listener_remember_tokens')->delete();
        $this->flushSession();
        $this->withCookie(ListenerSession::COOKIE, $cookie)->get('/profile')->assertRedirect(route('login'));
    }

    public function test_suspending_signs_out_at_once(): void
    {
        $user = $this->makeListener();
        $this->asListener($user)->get('/profile')->assertOk();

        $user->forceFill(['status' => User::SUSPENDED])->save();

        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_forgot_and_reset_password(): void
    {
        Notification::fake();
        $user = $this->makeListener();

        $known = $this->postJson('/forgot-password', ['email' => $user->email])->assertOk()->json('message');
        $unknown = $this->postJson('/forgot-password', ['email' => 'nobody@example.test'])->assertOk()->json('message');
        $this->assertSame($known, $unknown);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $this->assertNotSame($token, DB::table('password_reset_tokens')->value('token'));

        $new = ['token' => $token, 'email' => $user->email, 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'];
        $this->postJson('/reset-password', $new)->assertOk();
        $this->postJson('/reset-password', $new)->assertJsonValidationErrors('password'); // once only
        $this->postJson('/login', ['email' => $user->email, 'password' => 'brand-new-pass'])->assertOk();
    }

    public function test_expired_verification_link_is_refused(): void
    {
        $user = $this->makeListener(['email_verified_at' => null]);
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->travel(2)->hours();

        $this->get($link)->assertForbidden();
    }

    public function test_profile_changes_need_the_password_for_email_or_password(): void
    {
        Notification::fake();
        $user = $this->makeListener();
        $this->asListener($user);
        $same = ['name' => 'Renamed', 'username' => $user->username, 'email' => $user->email];

        $this->postJson('/account', $same)->assertOk();
        $this->assertSame('Renamed', $user->fresh()->name);
        $this->postJson('/account', ['email' => 'other@example.test'] + $same)->assertJsonValidationErrors('current_password');
        $this->postJson('/account', ['email' => 'other@example.test', 'current_password' => self::PASSWORD] + $same)
            ->assertJson(['redirect' => route('verify-email')]);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_delete_account(): void
    {
        $user = $this->makeListener(['email_verified_at' => null]);

        $this->postJson('/account/delete')->assertUnauthorized();
        $this->asListener($user)->postJson('/account/delete', ['current_password' => 'nope'])->assertJsonValidationErrors('current_password');
        $this->postJson('/account/delete', ['current_password' => self::PASSWORD])->assertOk();

        $this->assertModelMissing($user);
        $this->assertNull(session(ListenerSession::ID));
    }

    public function test_public_legal_pages_and_guest_menu(): void
    {
        foreach (['/privacy', '/terms', '/delete-account'] as $page) {
            $this->get($page)->assertOk();
        }
        $this->get('/')->assertSee('Sign In')->assertDontSee('data-listener-logout', false);
    }

    public function test_seeder_makes_three_listeners_once(): void
    {
        config(['staff.seed_password' => self::PASSWORD]);

        $this->seed(ListenerSeeder::class);
        $this->seed(ListenerSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertNull(User::where('username', 'unverified')->value('email_verified_at'));
    }
}
