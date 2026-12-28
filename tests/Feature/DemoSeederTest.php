<?php

namespace Tests\Feature;

use App\Models\{Comment, Lecture, OfficialCollection, Warning};
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_can_be_seeded_twice(): void
    {
        Storage::fake('local');
        config(['staff.seed_password' => 'Test-password-123']);

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(3, Lecture::count());
        $this->assertSame(5, Comment::withTrashed()->count());
        $this->assertSame([1, 1], [OfficialCollection::count(), Warning::count()]);
        Storage::disk('local')->assertExists('books/demo.pdf');
    }
}
