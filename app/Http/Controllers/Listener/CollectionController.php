<?php

namespace App\Http\Controllers\Listener;

use App\Http\Controllers\Controller;
use App\Models\{Collection, Lecture};
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:300']]);
        $user = $request->attributes->get('listener')->id;
        abort_if(Collection::where('user_id', $user)->count() >= 100, 422, 'You have reached 100 collections.');
        $collection = Collection::create(['user_id' => $user, 'name' => $data['name'], 'description' => $data['description'] ?? '', 'items' => []]);

        return response()->json(['id' => $collection->id], 201);
    }

    /** toggle adds or removes one lecture; delete removes the collection. Only the owner can find it. */
    public function update(Request $request, int $id, string $action)
    {
        $collection = Collection::where('user_id', $request->attributes->get('listener')->id)->findOrFail($id);
        if ($action === 'delete') {
            $collection->delete();

            return response()->json(['ok' => true]);
        }

        $code = $request->validate(['lecture' => ['required', 'string', 'max:100']])['lecture'];
        $items = $collection->items;
        $added = ! in_array($code, $items);
        abort_if($added && ! Lecture::live()->where('code', $code)->exists(), 404);
        $collection->update(['items' => $added ? [...$items, $code] : array_values(array_diff($items, [$code]))]);

        return response()->json(['added' => $added]);
    }
}
