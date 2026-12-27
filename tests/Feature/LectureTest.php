<?php

namespace Tests\Feature;

use App\Models\{Lecture, Sheikh, Staff};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LectureTest extends TestCase
{
    use RefreshDatabase;

    private function fakeMp3(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, '<?php echo 1;');

        return new UploadedFile($path, 'x.mp3', null, null, true);
    }

    public function test_upload_stream_seek_and_permissions(): void
    {
        Storage::fake('local');
        Sheikh::create(['code' => 'a', 'name' => 'Sheikh A']);
        Sheikh::create(['code' => 'b', 'name' => 'Sheikh B']);
        $staff = Staff::create(['name' => 'S', 'email' => 's@example.test', 'password' => 'secret-pass-123', 'role' => 'sheikh', 'sheikh_ref' => 'a']);
        $this->asStaff($staff);
        // A tiny real WAV header, so content detection sees audio.
        $wav = 'RIFF'.pack('V', 1036).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8).'data'.pack('V', 1000).str_repeat("\x80", 1000);
        $file = fn () => UploadedFile::fake()->createWithContent('talk.wav', $wav);
        $data = ['title' => 'First lesson', 'artistId' => 'a', 'status' => 'Published'];

        $this->postJson('/admin/catalog/track', $data)->assertStatus(422);
        $this->postJson('/admin/catalog/track', ['artistId' => 'b'] + $data + ['audio' => $file()])->assertForbidden();
        $this->postJson('/admin/catalog/track', $data + ['audio' => $this->fakeMp3()])->assertStatus(422);
        $code = $this->post('/admin/catalog/track', $data + ['audio' => $file()], ['Accept' => 'application/json'])->assertCreated()->json('id');

        $this->get("/audio/$code", ['Range' => 'bytes=10-19'])->assertStatus(206)->assertHeader('Content-Range', 'bytes 10-19/'.strlen($wav));
        $this->get('/')->assertSee($code);

        Lecture::first()->update(['downloadable' => false]);
        $this->get("/audio/$code/download")->assertForbidden();
        Lecture::first()->update(['status' => 'Scheduled', 'publish_at' => now()->addHour()]);
        $this->get("/audio/$code")->assertNotFound();
        $this->travel(2)->hours();
        $this->get("/audio/$code")->assertOk();
    }
}
