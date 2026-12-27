<?php

namespace App\Http\Controllers;

use App\Models\{AuditLog, Comment, Lecture, ListenerItem};
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommentController extends Controller
{
    /** Hidden and rejected comments, and people this listener blocked, are left out. */
    public function index(Request $request, string $code)
    {
        $lecture = Lecture::live()->where('code', $code)->firstOrFail();
        $me = $request->attributes->get('listener');
        $blocked = $me ? ListenerItem::where(['user_id' => $me->id, 'kind' => 'block'])->pluck('ref') : [];

        return Comment::with(['user', 'lecture'])->where('lecture_id', $lecture->id)->whereIn('status', ['Approved', 'Reported'])
            ->whereNotIn('user_id', $blocked)->latest('id')->limit(200)->get()->map->toClient();
    }

    public function store(Request $request, string $code)
    {
        $lecture = Lecture::live()->where('code', $code)->firstOrFail();
        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'parent' => ['nullable', Rule::exists('comments', 'id')->where('lecture_id', $lecture->id)->whereNull('parent_id')->whereNull('deleted_at')],
        ]);
        Comment::create(['user_id' => $request->attributes->get('listener')->id, 'lecture_id' => $lecture->id, 'parent_id' => $data['parent'] ?? null, 'body' => $data['body'],
            'status' => \App\Models\BannedWord::foundIn($data['body']) ? 'Pending' : 'Approved']);

        return response()->json(['ok' => true], 201);
    }

    /** report, block (its author) or delete (your own). */
    public function act(Request $request, Comment $comment, string $action)
    {
        $me = $request->attributes->get('listener')->id;
        if ($action === 'delete') {
            abort_unless($comment->user_id === $me, 403);
            $comment->delete();
        } elseif ($action === 'block') {
            abort_if($comment->user_id === $me, 422);
            ListenerItem::firstOrCreate(['user_id' => $me, 'kind' => 'block', 'ref' => (string) $comment->user_id]);
        } else {
            $comment->reporters = array_values(array_unique([...($comment->reporters ?? []), $me]));
            // Three different people take it off the site until a moderator looks. An approval stays.
            if (in_array($comment->status, ['Approved', 'Reported'])) {
                $comment->status = count($comment->reporters) >= 3 ? 'Pending' : 'Reported';
            }
            $comment->save();
        }

        return response()->json(['ok' => true]);
    }

    /** Staff: PUT sets the status, DELETE trashes, restore and force undo or finish that. */
    public function moderate(Request $request, int $id)
    {
        $staff = $request->attributes->get('staff');
        abort_unless(Permissions::can($staff->role, 'comments.moderate'), 403);
        $comment = Comment::withTrashed()->findOrFail($id);

        if ($request->isMethod('put')) {
            $comment->update($request->validate(['status' => ['required', Rule::in(['Approved', 'Rejected', 'Hidden', 'Pending'])]]));
        } elseif ($request->is('*/force')) {
            $comment->forceDelete();
        } elseif ($request->isMethod('delete')) {
            $comment->delete();
        } else {
            $comment->restore();
        }
        AuditLog::record($staff, 'Moderated', 'comment', $comment->body, $request->method().' '.$comment->status, $id);

        return response()->json(['ok' => true]);
    }
}
