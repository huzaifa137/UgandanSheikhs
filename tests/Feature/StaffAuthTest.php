<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Staff;
use App\Support\Permissions;
use App\Support\StaffSession;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAuthTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(string $email, string $password = self::PASSWORD, string $next = '')
    {
        return $this->postJson('/admin/login', compact('email', 'password', 'next'));
    }

    public function test_no_admin_page_or_action_works_signed_out(): void
    {
        foreach (array_keys(Permissions::PAGES) as $page) {
            $this->get("/admin/$page")->assertRedirect(route('admin.login', ['next' => $page]));
        }

        $target = $this->makeStaff('editor');
        $this->postJson('/admin/staff', [])->assertUnauthorized();
        $this->putJson("/admin/staff/{$target->id}", [])->assertUnauthorized();
        $this->deleteJson("/admin/staff/{$target->id}")->assertUnauthorized();
        $this->postJson("/admin/staff/{$target->id}/password")->assertUnauthorized();
        $this->postJson('/admin/password', [])->assertUnauthorized();
        $this->assertDatabaseCount('staff', 1);
    }

    public function test_each_role_opens_only_its_own_pages(): void
    {
        foreach (array_keys(Permissions::ROLES) as $role) {
            $staff = $this->makeStaff($role);

            foreach (array_keys(Permissions::PAGES) as $page) {
                $status = $this->asStaff($staff)->get("/admin/$page")->status();
                $this->assertSame(Permissions::canPage($role, $page) ? 200 : 403, $status, "$role on $page");
            }
        }
    }

    public function test_only_a_super_admin_can_manage_staff(): void
    {
        $target = $this->makeStaff('editor');

        foreach (['editor', 'moderator', 'sheikh'] as $role) {
            $this->asStaff($this->makeStaff($role));
            $this->postJson('/admin/staff', ['name' => 'Sneaky', 'email' => 'x@example.test', 'role' => 'super_admin'])->assertForbidden();
            $this->putJson("/admin/staff/{$target->id}", [])->assertForbidden();
            $this->deleteJson("/admin/staff/{$target->id}")->assertForbidden();
            $this->postJson("/admin/staff/{$target->id}/password")->assertForbidden();
        }

        $this->assertDatabaseMissing('staff', ['email' => 'x@example.test']);
    }

    public function test_sign_in_and_out(): void
    {
        $staff = $this->makeStaff();

        $this->signIn(strtoupper($staff->email), next: 'users')->assertOk()->assertJson(['redirect' => route('admin.users')]);
        $this->assertSame($staff->id, session(StaffSession::ID));
        $this->assertNotNull($staff->fresh()->last_login_at);

        $this->postJson('/admin/logout')->assertOk();
        $this->assertNull(session(StaffSession::ID));
        $this->assertSame(['Signed in', 'Signed out'], AuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_next_cannot_lead_to_another_site_or_a_closed_page(): void
    {
        $editor = $this->makeStaff('editor');

        foreach (['https://evil.test', '//evil.test', 'users'] as $next) {
            $this->signIn($editor->email, next: $next)->assertJson(['redirect' => route('admin.dashboard')]);
        }
    }

    public function test_wrong_email_and_wrong_password_give_the_same_message(): void
    {
        $staff = $this->makeStaff();

        $wrongPassword = $this->signIn($staff->email, 'nope')->assertUnprocessable()->json('errors.email.0');
        $wrongEmail = $this->signIn('nobody@example.test', 'nope')->assertUnprocessable()->json('errors.email.0');

        $this->assertSame($wrongPassword, $wrongEmail);
        $this->assertNull(session(StaffSession::ID));
    }

    public function test_disabled_account_is_refused_and_signed_out_at_once(): void
    {
        $staff = $this->makeStaff('editor');
        $this->asStaff($staff)->get('/admin/dashboard')->assertOk();

        $staff->update(['status' => Staff::DISABLED]);

        $this->get('/admin/dashboard')->assertRedirect();
        $this->assertNull(session(StaffSession::ID));
        $this->signIn($staff->email)->assertUnprocessable();
    }

    public function test_sign_in_is_rate_limited(): void
    {
        $staff = $this->makeStaff();

        for ($i = 0; $i < 5; $i++) {
            $this->signIn($staff->email, 'nope')->assertUnprocessable();
        }

        $this->signIn($staff->email)->assertStatus(429);
    }

    public function test_idle_session_expires(): void
    {
        $staff = $this->makeStaff();
        $this->asStaff($staff)->get('/admin/dashboard')->assertOk();

        $this->travel(config('staff.timeout_minutes') + 1)->minutes();

        $this->get('/admin/users')->assertRedirect(route('admin.login', ['expired' => 1, 'next' => 'users']));
    }

    public function test_temporary_password_must_be_changed_first(): void
    {
        $this->asStaff($this->makeStaff());
        $password = $this->postJson('/admin/staff', ['name' => 'New Editor', 'email' => 'New@Example.test', 'role' => 'editor'])
            ->assertCreated()->json('password');
        $this->postJson('/admin/logout');

        $this->signIn('new@example.test', $password)->assertJson(['redirect' => route('admin.password')]);
        $this->get('/admin/dashboard')->assertRedirect(route('admin.password'));
        $this->get('/admin/password')->assertOk()->assertSee('temporary password');

        $this->postJson('/admin/password', ['current' => $password, 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertJsonValidationErrors('password');
        $this->postJson('/admin/password', ['current' => 'wrong', 'password' => 'my-own-password', 'password_confirmation' => 'my-own-password'])
            ->assertJsonValidationErrors('current');
        $this->postJson('/admin/password', ['current' => $password, 'password' => 'my-own-password', 'password_confirmation' => 'my-own-password'])
            ->assertOk();

        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_password_reset_signs_the_person_out(): void
    {
        $editor = $this->makeStaff('editor');
        $oldHash = $editor->passwordFingerprint();

        $this->asStaff($this->makeStaff())->postJson("/admin/staff/{$editor->id}/password")->assertOk();

        $this->withSession([StaffSession::ID => $editor->id, StaffSession::SEEN => now()->timestamp, StaffSession::HASH => $oldHash])
            ->get('/admin/dashboard')->assertRedirect();
    }

    public function test_super_admin_edits_and_removes_staff_with_guards(): void
    {
        $me = $this->makeStaff();
        $editor = $this->makeStaff('editor');
        $this->asStaff($me);
        $fields = fn (Staff $s, array $change = []) => $change + ['name' => $s->name, 'email' => $s->email, 'role' => $s->role, 'status' => $s->status];

        $this->putJson("/admin/staff/{$me->id}", $fields($me, ['role' => 'editor']))->assertJsonValidationErrors('role');
        $this->deleteJson("/admin/staff/{$me->id}")->assertUnprocessable();
        $this->putJson("/admin/staff/{$editor->id}", $fields($editor, ['email' => $me->email]))->assertJsonValidationErrors('email');
        $this->putJson("/admin/staff/{$editor->id}", $fields($editor, ['role' => 'sheikh']))->assertJsonValidationErrors('sheikh_ref');
        $this->putJson("/admin/staff/{$editor->id}", $fields($editor, ['role' => 'moderator']))->assertOk();
        $this->deleteJson("/admin/staff/{$editor->id}")->assertOk();

        $this->assertModelMissing($editor);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Removed staff', 'staff_id' => $me->id]);
    }

    public function test_audit_log_is_shown_and_names_cannot_inject_script(): void
    {
        $me = $this->makeStaff();
        $this->asStaff($me)->postJson('/admin/staff', ['name' => '</script><b>x', 'email' => 'x@example.test', 'role' => 'editor'])->assertCreated();

        foreach (['/admin/audit', '/admin/roles'] as $page) {
            $this->get($page)->assertOk()->assertSee('x@example.test')->assertDontSee('</script><b>x', false);
        }
    }

    public function test_staff_create_command_makes_a_super_admin(): void
    {
        $this->artisan('staff:create')
            ->expectsQuestion('Full name', 'First Admin')
            ->expectsQuestion('E-mail', 'First@Example.test')
            ->expectsQuestion('Password', 'a-long-password')
            ->expectsQuestion('Password again', 'a-long-password')
            ->assertSuccessful();

        $this->assertDatabaseHas('staff', ['email' => 'first@example.test', 'role' => 'super_admin']);
    }

    public function test_seeder_makes_the_test_accounts_once_and_never_in_production(): void
    {
        config(['staff.seed_password' => self::PASSWORD]);

        $this->seed(StaffSeeder::class);
        $this->seed(StaffSeeder::class);
        $this->assertDatabaseCount('staff', 4);
        $this->assertSame(Staff::DISABLED, Staff::where('email', 'disabled.staff@example.test')->value('status'));

        Staff::query()->delete();
        $this->app['env'] = 'production';
        (new StaffSeeder)->run();
        $this->assertDatabaseCount('staff', 0);
    }
}
