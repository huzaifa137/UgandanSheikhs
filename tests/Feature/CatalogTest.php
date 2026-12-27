<?php

namespace Tests\Feature;

use App\Models\Series;
use App\Models\Sheikh;
use App\Models\Topic;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private const PIXEL = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        $this->seed(CatalogSeeder::class);
    }

    private function sheikh(array $change = [])
    {
        return $this->postJson('/admin/catalog/artist', $change + ['id' => 'new-sheikh', 'name' => 'New Sheikh', 'status' => 'Published']);
    }

    public function test_seeding_twice_keeps_admin_edits(): void
    {
        Sheikh::where('code', 'kitti')->update(['name' => 'Edited']);
        $this->seed(CatalogSeeder::class);

        $this->assertSame([10, 10, 21], [Topic::count(), Sheikh::count(), Series::count()]);
        $this->assertDatabaseHas('sheikhs', ['name' => 'Edited']);
    }

    public function test_a_sheikh_added_in_admin_appears_on_the_site(): void
    {
        $this->asStaff($this->makeStaff('editor'));
        $this->sheikh(['img' => self::PIXEL])->assertCreated();

        $image = Sheikh::where('code', 'new-sheikh')->value('image');
        $this->assertStringStartsWith('uploads/sheikhs/', $image);
        Storage::disk('uploads')->assertExists(substr($image, 8));
        $this->get('/')->assertSee('New Sheikh');

        $this->putJson('/admin/catalog/artist/new-sheikh', ['status' => 'Draft'])->assertOk();
        $this->get('/')->assertDontSee('New Sheikh');
    }

    public function test_bad_pictures_and_duplicates_are_refused(): void
    {
        $this->asStaff($this->makeStaff());

        $this->sheikh(['img' => 'data:image/png;base64,'.base64_encode('<?php echo 1;')])->assertJsonValidationErrors('img');
        $this->sheikh(['img' => 'data:image/svg+xml;base64,PHN2Zz4='])->assertJsonValidationErrors('img');
        $this->sheikh(['id' => 'kitti'])->assertJsonValidationErrors('id');
        $this->sheikh(['id' => '../x'])->assertJsonValidationErrors('id');
        $this->assertDatabaseCount('sheikhs', 10);
    }

    public function test_series_and_topic_rename(): void
    {
        $this->asStaff($this->makeStaff());
        $this->postJson('/admin/catalog/album', ['id' => 'alb-new', 'title' => 'New Series', 'artistId' => 'kitti', 'genre' => 'Fiqh'])->assertCreated();
        $this->putJson('/admin/catalog/genre/fiqh', ['name' => 'Jurisprudence'])->assertOk();

        $this->assertSame('Jurisprudence', Series::where('code', 'alb-new')->first()->topic->name);
        $this->putJson('/admin/catalog/album/alb-new', ['genre' => 'No such topic'])->assertJsonValidationErrors('genre');
    }

    public function test_trash_restore_and_delete_forever(): void
    {
        $this->asStaff($this->makeStaff());
        $this->sheikh()->assertCreated();

        $this->deleteJson('/admin/catalog/artist/new-sheikh')->assertOk();
        $this->get('/')->assertDontSee('New Sheikh');
        $this->get('/admin/trash')->assertSee('new-sheikh');
        $this->postJson('/admin/catalog/artist/new-sheikh/restore')->assertOk();
        $this->assertNotSoftDeleted('sheikhs', ['code' => 'new-sheikh']);

        $this->deleteJson('/admin/catalog/artist/new-sheikh/force')->assertStatus(409);
        $this->deleteJson('/admin/catalog/artist/new-sheikh');
        $this->deleteJson('/admin/catalog/artist/new-sheikh/force')->assertOk();
        $this->assertDatabaseMissing('sheikhs', ['code' => 'new-sheikh']);

        $this->deleteJson('/admin/catalog/artist/kitti');
        $this->deleteJson('/admin/catalog/artist/kitti/force')->assertJsonValidationErrors('id');
    }

    public function test_roles_are_enforced(): void
    {
        $this->sheikh()->assertUnauthorized();

        $this->asStaff($this->makeStaff('moderator'));
        $this->sheikh()->assertForbidden();
        $this->deleteJson('/admin/catalog/album/alb-1')->assertForbidden();

        $this->asStaff($this->makeStaff('editor'));
        $this->deleteJson('/admin/catalog/album/alb-1')->assertOk();
        $this->deleteJson('/admin/catalog/album/alb-1/force')->assertForbidden();
    }

    public function test_sheikh_account_is_limited_to_its_own_records(): void
    {
        $this->asStaff($this->makeStaff('sheikh'));   // linked to hamza-kayiira

        $this->putJson('/admin/catalog/artist/hamza-kayiira', ['bio' => 'My words', 'featured' => true])->assertOk();
        $this->assertDatabaseHas('sheikhs', ['code' => 'hamza-kayiira', 'bio' => 'My words', 'featured' => false]);

        $this->putJson('/admin/catalog/artist/kitti', ['bio' => 'x'])->assertForbidden();
        $this->putJson('/admin/catalog/album/alb-2', ['title' => 'Taken over'])->assertForbidden();
        $this->putJson('/admin/catalog/album/alb-1', ['artistId' => 'kitti'])->assertForbidden();
        $this->postJson('/admin/catalog/album', ['id' => 'alb-x', 'title' => 'For another', 'artistId' => 'kitti'])->assertForbidden();
        $this->postJson('/admin/catalog/album', ['id' => 'alb-x', 'title' => 'My series', 'artistId' => 'hamza-kayiira'])->assertCreated();
        $this->sheikh()->assertForbidden();
        $this->deleteJson('/admin/catalog/album/alb-1')->assertForbidden();
        $this->putJson('/admin/catalog/genre/fiqh', ['name' => 'x y'])->assertForbidden();

        $this->get('/admin/albums')->assertSee('My series')->assertDontSee('Stories of the Prophets');
    }
}
