<?php

namespace Tests\Feature;

use App\Models\{Comment, Lecture, OfficialCollection, Setting, Sheikh, Warning};
use App\Support\Shared;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedAdminTest extends TestCase
{
    use RefreshDatabase;

    private function lecture(string $code = 'lec-1', string $status = 'Published'): Lecture
    {
        $sheikh = Sheikh::firstOrCreate(['code' => 'a'], ['name' => 'Sheikh A']);

        return Lecture::create(['code' => $code, 'sheikh_id' => $sheikh->id, 'title' => "Title $code", 'year' => 2026, 'status' => $status, 'audio_path' => 'x.mp3']);
    }

    public function test_settings_are_saved_and_each_role_changes_only_its_own(): void
    {
        $this->asStaff($this->makeStaff('super_admin'));
        $this->putJson('/admin/settings/branding', ['siteName' => 'My Site', 'tagline' => '', 'logo' => ''])->assertOk();
        $this->putJson('/admin/settings/maintenance', ['on' => true, 'message' => 'Back soon'])->assertOk();
        $this->putJson('/admin/settings/maintenance', ['on' => false])->assertOk();
        $this->putJson('/admin/settings/email', ['templates' => ['welcome' => ['subject' => 'Hi', 'body' => 'There']]])->assertOk();
        $this->assertSame('Back soon', Setting::read('maintenance')['message']);
        $this->assertFalse(Setting::read('maintenance')['on']);
        $this->assertSame('', Setting::read('branding')['tagline']);
        // Resetting the last custom template leaves none.
        $this->putJson('/admin/settings/email', ['templates' => (object) []])->assertOk();
        $this->assertSame([], Setting::read('email')['templates']);
        $this->putJson('/admin/settings/branding', ['logo' => 'javascript:alert(1)'])->assertStatus(422);
        $this->putJson('/admin/settings/nonsense', [])->assertNotFound();

        $this->asStaff($this->makeStaff('moderator'));
        $this->putJson('/admin/settings/moderation', ['profanityFilter' => false])->assertOk();
        $this->putJson('/admin/settings/maintenance', ['on' => true])->assertForbidden();
        $this->putJson('/admin/settings/featured', ['hero' => 'x'])->assertForbidden();

        $this->asStaff($this->makeStaff('editor'));
        $this->putJson('/admin/settings/branding', ['siteName' => 'Nope'])->assertForbidden();
        $this->putJson('/admin/settings/moderation', ['profanityFilter' => true])->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['action' => 'Changed settings', 'label' => 'branding']);
    }

    public function test_featured_lists_reach_listeners_and_can_be_reset(): void
    {
        $this->asStaff($this->makeStaff('editor'));
        $this->putJson('/admin/settings/featured', ['lists' => ['artists' => ['a', 'b']]])->assertOk();
        $this->putJson('/admin/settings/featured', ['lists' => ['albums' => ['s1']]])->assertOk();
        $this->putJson('/admin/settings/featured', ['hero' => 's1'])->assertOk();
        $this->putJson('/admin/settings/featured', ['lists' => ['artists' => []]])->assertOk();
        $this->assertSame([[], ['s1'], 's1'], [Setting::read('featured')['lists']['artists'], Setting::read('featured')['lists']['albums'], Setting::read('featured')['hero']]);
        $this->get('/')->assertOk()->assertSee('window.SHARED', false);
        $this->assertSame('s1', Shared::forListeners()['featured']['hero']);

        $this->deleteJson('/admin/settings/featured')->assertOk();
        $this->assertNull(Setting::read('featured'));
    }

    public function test_curated_collections_are_public_and_hide_unpublished_lectures(): void
    {
        $this->lecture('lec-1');
        $this->lecture('lec-2', 'Draft');
        $this->asStaff($this->makeStaff('editor'));
        $id = $this->postJson('/admin/collections', ['name' => '<b>Ramadan&#39;s</b>'])->assertCreated()->json('id');
        foreach (['lec-1', 'lec-2'] as $code) {
            $this->postJson("/admin/collections/$id/toggle", ['lecture' => $code])->assertOk()->assertJson(['added' => true]);
        }
        $this->postJson("/admin/collections/$id/toggle", ['lecture' => 'missing'])->assertStatus(422);

        $public = Shared::forListeners()['collections'][0];
        $this->assertSame(['lec-1'], $public['items']);
        $this->assertSame('‹b›Ramadan＆#39;s‹/b›', $public['name']);

        $this->asStaff($this->makeStaff('moderator'));
        $this->postJson('/admin/collections', ['name' => 'No'])->assertForbidden();
        $this->deleteJson("/admin/collections/$id")->assertForbidden();
        $this->asStaff($this->makeStaff('super_admin'));
        $this->deleteJson("/admin/collections/$id")->assertOk();
        $this->assertSame(0, OfficialCollection::count());
    }

    public function test_warnings_are_kept_on_the_account_and_only_shown_to_allowed_staff(): void
    {
        $user = $this->makeListener();
        $this->asStaff($this->makeStaff('editor'));
        $this->postJson('/admin/warnings', ['users' => [$user->id], 'message' => 'Be kind'])->assertForbidden();
        $this->asStaff($this->makeStaff('moderator'));
        $this->postJson('/admin/warnings', ['users' => [$user->id], 'message' => 'Be kind'])->assertCreated();
        $this->get('/admin/users')->assertOk()->assertSee('Be kind');
        $this->assertSame('Be kind', Shared::forStaff($this->makeStaff('moderator'))['warnings'][0]['reason']);
        $editor = $this->makeStaff('editor');
        $this->assertSame([], Shared::forStaff($editor)['warnings']);
        $this->asStaff($editor)->get('/admin/comments')->assertOk()->assertDontSee('Be kind');
        $this->assertArrayNotHasKey('warnings', Shared::forListeners());
        $user->delete();
        $this->assertSame(0, Warning::count());
    }

    public function test_moderation_settings_change_what_the_server_does(): void
    {
        $this->lecture();
        $this->asStaff($this->makeStaff('moderator'));
        $this->postJson('/admin/words', ['word' => 'spam'])->assertOk();
        $this->putJson('/admin/settings/moderation', ['profanityFilter' => false, 'autoHideAfter' => 1])->assertOk();

        $this->asListener($this->makeListener());
        $this->postJson('/comments/lec-1', ['body' => 'spam'])->assertCreated();
        $comment = Comment::firstOrFail();
        $this->assertSame('Approved', $comment->status);
        $this->asListener($this->makeListener());
        $this->postJson("/comment/{$comment->id}/report")->assertOk();
        $this->assertSame('Pending', $comment->fresh()->status);
    }
}
