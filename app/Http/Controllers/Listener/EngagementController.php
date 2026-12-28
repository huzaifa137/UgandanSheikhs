<?php

namespace App\Http\Controllers\Listener;

use App\Http\Controllers\Controller;
use App\Models\{Lecture, ListenerItem, Sheikh};
use Illuminate\Http\Request;

class EngagementController extends Controller
{
    /** on=false removes; otherwise the item is added, or its position updated. */
    public function save(Request $request, string $kind, string $ref)
    {
        $data = $request->validate(['on' => ['sometimes', 'boolean'], 'position' => ['sometimes', 'integer', 'between:0,86400']]);
        $key = ['user_id' => $request->attributes->get('listener')->id, 'kind' => $kind, 'ref' => $ref];

        if (! ($data['on'] ?? true)) {
            // history/all clears the whole list.
            if ($kind === 'history' && $ref === 'all') {
                unset($key['ref']);
            }
            ListenerItem::where($key)->delete();

            return response()->json(['ok' => true]);
        }

        $exists = $kind === 'follow'
            ? Sheikh::where('code', $ref)->where('status', 'Published')->exists()
            : Lecture::live()->where('code', $ref)->exists();
        abort_unless($exists, 404);

        $item = ListenerItem::firstOrNew($key);
        $item->position = $data['position'] ?? $item->position ?? 0;
        $item->updated_at = now();
        $item->save();

        return response()->json(['ok' => true]);
    }
}
