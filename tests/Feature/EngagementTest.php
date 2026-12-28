<?php

namespace Tests\Feature;

use App\Models\{Lecture, ListenerItem, Sheikh};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EngagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_likes_follows_and_position_are_kept_on_the_account(): void
    {
        $sheikh = Sheikh::create(['code' => 'a', 'name' => 'Sheikh A']);
        Lecture::create(['code' => 'lec-1', 'sheikh_id' => $sheikh->id, 'title' => 'One', 'year' => 2026, 'status' => 'Published', 'audio_path' => 'lectures/x.mp3']);

        $this->postJson('/me/like/lec-1', ['on' => true])->assertUnauthorized();
        $user = $this->makeListener();
        $this->asListener($user);
        $this->postJson('/me/like/lec-1', ['on' => true])->assertOk();
        $this->postJson('/me/follow/a', ['on' => true])->assertOk();
        $this->postJson('/me/history/lec-1', ['position' => 90])->assertOk();
        $this->postJson('/me/history/lec-1', ['position' => 120])->assertOk();
        $this->postJson('/me/like/nothing', ['on' => true])->assertNotFound();

        $me = ListenerItem::forClient($user);
        $this->assertSame(['lec-1'], $me['likes']);
        $this->assertSame(['a'], $me['follows']);
        // Saves like these must not use up the much smaller comment limit.
        for ($i = 0; $i < 8; $i++) {
            $this->postJson('/me/history/lec-1', ['position' => 120])->assertOk();
        }
        $this->assertNotSame(429, $this->postJson('/comments/lec-1', ['body' => 'Salaam'])->status());
        $this->assertSame(120, $me['history'][0]['pos']);
        $this->get('/liked')->assertOk()->assertSee('window.ME', false);

        $this->postJson('/me/like/lec-1', ['on' => false])->assertOk();
        $this->assertSame([], ListenerItem::forClient($user)['likes']);

        $this->postJson('/me/history/all', ['on' => false])->assertOk();
        $this->assertSame([], ListenerItem::forClient($user)['history']);
        $this->assertSame(['a'], ListenerItem::forClient($user)['follows']);
    }
}
