<?php

namespace Database\Seeders;

use App\Models\{BannedWord, Book, Collection, Comment, Lecture, ListenerItem, OfficialCollection, Series, Sheikh, Topic, User, Warning};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() || strlen((string) config('staff.seed_password')) < config('staff.min_password')) {
            $this->command?->error('DemoSeeder skipped: never on the live site, and SEED_PASSWORD must be set in .env.');

            return;
        }

        $this->call([CatalogSeeder::class, StaffSeeder::class, ListenerSeeder::class]);

        $sheikh = Sheikh::where('code', 'hamza-kayiira')->firstOrFail();
        $topic = Topic::orderBy('id')->firstOrFail();

        Storage::disk('local')->put('lectures/demo.wav', $this->wav(90));
        Storage::disk('local')->put('books/demo.pdf', $pdf = $this->pdf(6));

        $series = Series::withTrashed()->firstOrCreate(['code' => 'alb-demo'], [
            'sheikh_id' => $sheikh->id, 'topic_id' => $topic->id, 'title' => 'Demo Test Series', 'year' => 2026,
            'status' => 'Published', 'book_ids' => ['bk-demo'],
        ]);

        foreach ([['lec-demo-1', 'Demo Test Lecture', 'Published'], ['lec-demo-2', 'Demo Draft Lecture', 'Draft'], ['lec-demo-3', 'Demo Scheduled Lecture', 'Scheduled']] as $i => [$code, $title, $status]) {
            Lecture::withTrashed()->firstOrCreate(['code' => $code], [
                'sheikh_id' => $sheikh->id, 'series_id' => $series->id, 'topic_id' => $topic->id, 'title' => $title,
                'description' => 'Demo lecture used to test the site.', 'year' => 2026, 'position' => $i + 1,
                'duration' => 90, 'audio_path' => 'lectures/demo.wav', 'status' => $status,
                'publish_at' => $status === 'Scheduled' ? now()->addDays(7) : null,
            ]);
        }

        Book::withTrashed()->firstOrCreate(['code' => 'bk-demo'], [
            'sheikh_id' => $sheikh->id, 'topic_id' => $topic->id, 'title' => 'Demo Test Book', 'pages' => 6,
            'fileSize' => strlen($pdf), 'file_path' => 'books/demo.pdf', 'status' => 'Published',
        ]);

        $listener = User::where('email', 'listener@example.test')->firstOrFail();
        $other = User::firstOrNew(['email' => 'second@example.test']);
        $other->fill(['name' => 'Second Listener', 'username' => 'second', 'status' => 'Active', 'password' => config('staff.seed_password')]);
        $other->email_verified_at = now();
        $other->save();

        foreach ([['like', 'lec-demo-1', 0], ['history', 'lec-demo-1', 30], ['follow', 'hamza-kayiira', 0]] as [$kind, $ref, $position]) {
            ListenerItem::firstOrCreate(['user_id' => $listener->id, 'kind' => $kind, 'ref' => $ref], ['position' => $position]);
        }

        Collection::firstOrCreate(['user_id' => $listener->id, 'name' => 'My test list'], ['description' => '', 'items' => ['lec-demo-1']]);

        OfficialCollection::firstOrCreate(['name' => 'Demo Curated List'], ['description' => 'Made by staff for everyone.', 'items' => ['lec-demo-1']]);
        Warning::firstOrCreate(['user_id' => $other->id, 'message' => 'Demo warning'], ['staff_name' => 'Demo seeder']);

        BannedWord::firstOrCreate(['word' => 'badword']);
        $lecture = Lecture::withTrashed()->where('code', 'lec-demo-1')->firstOrFail();
        $comment = fn (User $u, string $body, array $more = []) => Comment::withTrashed()->firstOrCreate(
            ['user_id' => $u->id, 'lecture_id' => $lecture->id, 'body' => $body], $more + ['status' => 'Approved']
        );
        $first = $comment($listener, 'A real comment from the browser');
        $comment($other, 'My reply to you', ['parent_id' => $first->id]);
        $comment($other, 'This one was reported', ['status' => 'Reported', 'reporters' => [$listener->id]]);
        $comment($other, 'This has badword inside', ['status' => 'Pending']);
        $trashed = $comment($other, 'Trash me please');
        if ($trashed->wasRecentlyCreated) {
            $trashed->delete();
        }

        foreach ([[Sheikh::class, 'demo-trashed-sheikh', ['name' => 'Demo Trashed Sheikh']], [Topic::class, 'demo-trashed-topic', ['name' => 'Demo Trashed Topic', 'slug' => 'demo-trashed-topic']]] as [$model, $code, $data]) {
            $row = $model::withTrashed()->firstOrCreate(['code' => $code], $data);
            if ($row->wasRecentlyCreated) {
                $row->delete();
            }
        }
    }

    private function wav(int $seconds): string
    {
        $data = '';
        for ($i = 0; $i < 8000 * $seconds; $i++) {
            $data .= chr(128 + (int) (40 * sin($i * 2 * M_PI * 330 / 8000)));
        }

        return 'RIFF'.pack('V', 36 + strlen($data)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8).'data'.pack('V', strlen($data)).$data;
    }

    private function pdf(int $pages): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Count '.$pages.' /Kids ['.implode(' ', array_map(fn ($i) => (4 + 2 * $i).' 0 R', range(0, $pages - 1))).'] >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        for ($i = 0; $i < $pages; $i++) {
            $text = 'BT /F1 28 Tf 72 750 Td (Demo test book, page '.($i + 1).') Tj ET';
            $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.(5 + 2 * $i).' 0 R >>';
            $objects[] = '<< /Length '.strlen($text).">>\nstream\n".$text."\nendstream";
        }
        $pdf = "%PDF-1.4\n";
        $offsets = '';
        foreach ($objects as $i => $object) {
            $offsets .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($i + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $size = count($objects) + 1;

        return $pdf."xref\n0 $size\n0000000000 65535 f \n".$offsets."trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }
}
