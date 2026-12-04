<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SheikhController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'followers' => 'nullable|string|max:16',
            'listeners' => 'nullable|string|max:16',
            'genre' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'img' => 'nullable|string|max:255',
            'cover' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:5000',
            'status' => 'required|in:Published,Draft',
        ];
    }

    private function data(Request $r): array
    {
        $d = $r->validate($this->rules());
        $d['verified'] = $r->boolean('verified');
        foreach (['followers', 'listeners'] as $k) {
            $d[$k] = $d[$k] ?? '0';
        }
        $d['genre'] = $d['genre'] ?? 'Islamic Studies';
        $d['country'] = $d['country'] ?? 'Uganda';
        return $d;
    }

    public function index()
    {
        return view('admin.sheikhs.index', [
            'sheikhs' => Artist::orderBy('sort')->orderBy('name')->get(),
            'lectures' => DB::table('tracks')->whereNull('deleted_at')->selectRaw('artist_id, count(*) n')->groupBy('artist_id')->pluck('n', 'artist_id'),
        ]);
    }

    public function create()
    {
        return view('admin.sheikhs.form', ['artist' => null]);
    }

    public function store(Request $r)
    {
        $d = $this->data($r);
        $base = Str::slug($d['name']) ?: 'sheikh';
        $id = $base;
        for ($n = 2; Artist::withTrashed()->whereKey($id)->exists(); $n++) {   // ids are never reused, even after delete
            $id = "$base-$n";
        }
        Artist::create($d + ['id' => $id, 'sort' => (int) Artist::withTrashed()->max('sort') + 1]);
        return redirect()->route('admin.sheikhs.index')->with('ok', "Added {$d['name']}. Press \"Export catalog\" to publish.");
    }

    public function edit(Artist $artist)
    {
        return view('admin.sheikhs.form', ['artist' => $artist]);
    }

    public function update(Request $r, Artist $artist)
    {
        $artist->update($this->data($r));
        return redirect()->route('admin.sheikhs.index')->with('ok', "Saved {$artist->name}. Press \"Export catalog\" to publish.");
    }

    public function destroy(Artist $artist)
    {
        $artist->delete();    // soft delete: the id stays reserved; the sheikh's series and lectures leave the catalog too
        return redirect()->route('admin.sheikhs.index')->with('ok', "Removed {$artist->name} (their series and lectures leave the catalog).");
    }

    public function toggle(Artist $artist)
    {
        $artist->update(['status' => $artist->status === 'Published' ? 'Draft' : 'Published']);
        return back()->with('ok', "{$artist->name} is now {$artist->status}.");
    }

    public function export()
    {
        $code = Artisan::call('catalog:export');
        $out = trim(Artisan::output());
        return back()->with($code === 0 ? 'ok' : 'err', $out ?: 'Export finished.');
    }
}
