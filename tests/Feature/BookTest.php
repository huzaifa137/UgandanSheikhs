<?php

namespace Tests\Feature;

use App\Models\{Book, Sheikh};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_page_gets_the_catalog(): void
    {
        $this->get('/reader')->assertOk()->assertSee('window.CATALOG', false);
    }

    public function test_upload_read_and_download_switch(): void
    {
        Storage::fake('local');
        Sheikh::create(['code' => 'a', 'name' => 'Sheikh A']);
        $this->asStaff($this->makeStaff());
        $pdf = UploadedFile::fake()->createWithContent('b.pdf', "%PDF-1.4\n".str_repeat('x', 500));
        $data = ['title' => 'A book', 'sheikhId' => 'a', 'pages' => 3, 'status' => 'Published', 'downloadable' => 0, 'pdf' => $pdf];

        $code = $this->post('/admin/catalog/book', $data, ['Accept' => 'application/json'])->assertCreated()->json('id');
        $this->get("/book-file/$code", ['Range' => 'bytes=0-7'])->assertStatus(206);
        $this->get("/book-file/$code/download")->assertForbidden();
        $this->get('/books')->assertSee($code);

        $this->putJson("/admin/catalog/book/$code", ['status' => 'Draft'])->assertOk();
        $this->get("/book-file/$code")->assertNotFound();
        $this->assertSame(1, Book::count());
    }
}
