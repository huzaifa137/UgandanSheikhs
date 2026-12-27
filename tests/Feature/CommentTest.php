<?php

namespace Tests\Feature;

use App\Models\{Comment, Lecture, Sheikh};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_report_block_and_moderate(): void
    {
        $sheikh = Sheikh::create(['code' => 'a', 'name' => 'Sheikh A']);
        Lecture::create(['code' => 'lec-1', 'sheikh_id' => $sheikh->id, 'title' => 'One', 'year' => 2026, 'status' => 'Published', 'audio_path' => 'x.mp3']);
        $this->postJson('/comments/lec-1', ['body' => 'hi'])->assertUnauthorized();

        $this->asListener($this->makeListener());
        $this->postJson('/comments/lec-1', ['body' => '<img src=x>'])->assertCreated();
        $id = Comment::first()->id;
        $this->getJson('/comments/lec-1')->assertJsonPath('0.body', '‹img src=x›');
        $this->postJson("/comment/$id/report")->assertOk();
        $this->assertSame('Reported', Comment::first()->status);

        $this->asStaff($this->makeStaff('moderator'));
        $this->putJson("/admin/catalog/comment/$id", ['status' => 'Hidden'])->assertOk();
        $this->getJson('/comments/lec-1')->assertExactJson([]);
    }
}
