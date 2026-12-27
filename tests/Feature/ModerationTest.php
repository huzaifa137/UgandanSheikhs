<?php

namespace Tests\Feature;

use App\Models\{Comment, Lecture, Sheikh};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_banned_words_hold_comments_and_suspension_stops_the_listener(): void
    {
        $sheikh = Sheikh::create(['code' => 'a', 'name' => 'Sheikh A']);
        Lecture::create(['code' => 'lec-1', 'sheikh_id' => $sheikh->id, 'title' => 'One', 'year' => 2026, 'status' => 'Published', 'audio_path' => 'x.mp3']);
        $user = $this->makeListener();

        $this->asStaff($this->makeStaff('moderator'));
        $this->postJson('/admin/words', ['word' => 'Spam'])->assertOk();

        $this->asListener($user);
        $this->postJson('/comments/lec-1', ['body' => 'buy SPAM now'])->assertCreated();
        $this->postJson('/comments/lec-1', ['body' => 'spammer is another word'])->assertCreated();
        $this->assertSame(['Pending', 'Approved'], Comment::orderBy('id')->pluck('status')->all());

        $this->putJson("/admin/catalog/user/{$user->id}", ['status' => 'Suspended'])->assertOk();
        $this->postJson('/comments/lec-1', ['body' => 'again'])->assertUnauthorized();
    }
}
