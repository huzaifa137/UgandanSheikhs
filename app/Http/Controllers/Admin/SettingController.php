<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AuditLog, Setting};
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Platform settings and the homepage lists. A save carries only the fields that changed. */
class SettingController extends Controller
{
    /** Section => the admin page a role needs to be allowed to change it. */
    private const PAGE = ['moderation' => 'moderation', 'featured' => 'featured'];

    public function update(Request $request, string $section)
    {
        $staff = $this->allow($request, $section);
        $data = $request->validate($this->rules($section));
        $row = Setting::firstOrNew(['key' => $section]);
        $value = $row->value ?? [];

        foreach ($data as $key => $new) {
            // Each featured list and each e-mail template is replaced as a whole.
            $value[$key] = $key === 'lists' ? $new + ($value[$key] ?? []) : ($new ?? '');
        }
        $row->value = $value;
        $row->save();
        AuditLog::record($staff, $section === 'featured' ? 'Changed featured content' : 'Changed settings', 'settings', $section, implode(', ', array_keys($data)));

        return response()->json(['ok' => true]);
    }

    /** "Reset to default" on the Featured page. */
    public function resetFeatured(Request $request)
    {
        $staff = $this->allow($request, 'featured');
        Setting::where('key', 'featured')->delete();
        AuditLog::record($staff, 'Changed featured content', 'settings', 'Reset to default');

        return response()->json(['ok' => true]);
    }

    private function allow(Request $request, string $section)
    {
        $staff = $request->attributes->get('staff');
        abort_unless(Permissions::canPage($staff->role, self::PAGE[$section] ?? 'settings'), 403);

        return $staff;
    }

    private function rules(string $section): array
    {
        $text = fn (int $max) => ['sometimes', 'nullable', 'string', "max:$max"];
        $bool = ['sometimes', 'boolean'];
        $int = fn (int $min, int $max) => ['sometimes', 'integer', "between:$min,$max"];

        return match ($section) {
            'branding' => [
                'siteName' => ['sometimes', 'string', 'min:2', 'max:60'], 'tagline' => $text(120),
                'supportEmail' => ['sometimes', 'nullable', 'email', 'max:191'],
                'logo' => ['sometimes', 'nullable', 'string', 'max:400000', 'regex:/^data:image\/(png|jpeg|webp);base64,[A-Za-z0-9+\/=]+$/'],
            ],
            'uploads' => [
                'maxAudioMB' => $int(1, 2000), 'maxPdfMB' => $int(1, 500), 'maxImageMB' => $int(1, 50), 'requireReview' => $bool,
                'audioFormats' => ['sometimes', 'array', 'min:1'], 'audioFormats.*' => [Rule::in(['mp3', 'm4a', 'wav', 'flac', 'ogg', 'aac', 'opus'])],
            ],
            'audio' => [
                'bitrate' => ['sometimes', Rule::in([64, 96, 128, 192, 256])], 'lowBandwidth' => $bool, 'normalize' => $bool, 'mono' => $bool,
                'downloadQuality' => ['sometimes', Rule::in(['standard', 'high', 'original'])],
            ],
            'email' => [
                'templates' => ['present', 'array:welcome,reset,warning,report,published,summary'],
                'templates.*.subject' => ['required', 'string', 'max:140'], 'templates.*.body' => ['required', 'string', 'max:5000'],
            ],
            'maintenance' => [
                'on' => $bool, 'title' => $text(80), 'message' => $text(300), 'until' => ['sometimes', 'nullable', 'date'], 'allowAdmins' => $bool,
            ],
            'security' => ['trashDays' => $int(0, 365), 'confirmDestructive' => $bool],
            'moderation' => ['autoHideAfter' => $int(0, 50), 'profanityFilter' => $bool],
            'featured' => [
                'hero' => $text(100),
                'lists' => ['sometimes', 'array:artists,albums,editor,playlists'],
                'lists.*' => ['array', 'max:12'], 'lists.*.*' => ['string', 'max:100'],
            ],
        };
    }
}
