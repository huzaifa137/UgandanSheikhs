<?php

namespace Tests\Feature;

use App\Models\{Lecture, ListenerItem, Sheikh};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_collections_are_private_to_their_owner(): void
    {
        $sheikh = Sheikh::create(['code' => 'a', 'name' => 'Sheikh A']);
        Lecture::create(['code' => 'lec-1', 'sheikh_id' => $sheikh->id, 'title' => 'One', 'year' => 2026, 'status' => 'Published', 'audio_path' => 'x.mp3']);
        $owner = $this->makeListener();
        $this->asListener($owner);
        $id = $this->postJson('/me/collections', ['name' => 'Friday'])->assertCreated()->json('id');
        $this->postJson("/me/collections/$id/toggle", ['lecture' => 'lec-1'])->assertJson(['added' => true]);
        $this->assertSame(['lec-1'], ListenerItem::forClient($owner)['collections'][0]['items']);

        $this->asListener($this->makeListener(['email' => 'other@example.test', 'username' => 'other']));
        $this->postJson("/me/collections/$id/delete")->assertNotFound();
    }
}
