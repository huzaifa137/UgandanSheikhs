<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AuditLog, Lecture, OfficialCollection};
use App\Support\Permissions;
use Illuminate\Http\Request;

class OfficialCollectionController extends Controller
{
    public function store(Request $request)
    {
        $staff = $this->allow($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:300']]);
        $collection = OfficialCollection::create(['name' => $data['name'], 'description' => $data['description'] ?? '', 'items' => []]);
        AuditLog::record($staff, 'Created', 'collection', $collection->name, '', $collection->id);

        return response()->json(['id' => $collection->id], 201);
    }

    /** toggle adds or removes one lecture. */
    public function toggle(Request $request, OfficialCollection $collection)
    {
        $staff = $this->allow($request);
        $code = $request->validate(['lecture' => ['required', 'string', 'max:100']])['lecture'];
        $items = $collection->items;
        $added = ! in_array($code, $items);
        abort_if($added && ! Lecture::where('code', $code)->exists(), 422, 'That lecture is not saved on the server.');
        abort_if($added && count($items) >= 200, 422, 'A collection holds up to 200 lectures.');
        $collection->update(['items' => $added ? [...$items, $code] : array_values(array_diff($items, [$code]))]);
        AuditLog::record($staff, 'Edited', 'collection', $collection->name, ($added ? 'Added ' : 'Removed ').$code, $collection->id);

        return response()->json(['added' => $added]);
    }

    public function destroy(Request $request, OfficialCollection $collection)
    {
        $staff = $this->allow($request);
        AuditLog::record($staff, 'Deleted forever', 'collection', $collection->name, '', $collection->id);
        $collection->delete();

        return response()->json(['ok' => true]);
    }

    private function allow(Request $request)
    {
        $staff = $request->attributes->get('staff');
        abort_unless(Permissions::canPage($staff->role, 'playlists'), 403);

        return $staff;
    }
}
