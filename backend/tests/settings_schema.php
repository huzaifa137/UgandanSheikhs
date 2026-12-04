<?php
/* Run: php backend/tests/settings_schema.php   (no Laravel needed). Checks the rules the server enforces on admin settings. */
require __DIR__ . '/../app/Services/SettingsSchema.php';
use App\Services\SettingsSchema as S;

$fails = 0;
function ok(bool $c, string $m): void { global $fails; echo ($c ? 'PASS ' : 'FAIL ') . $m . "\n"; if (!$c) $fails++; }
function refused(callable $f): ?string { try { $f(); return null; } catch (InvalidArgumentException $e) { return $e->getMessage(); } }

$d = S::defaults();
foreach (S::sections() as $sec) ok(S::clean($sec, [], []) == $d[$sec], "defaults pass their own rules: $sec");
ok(S::clean('security', ['timeoutMin' => 60]) ['timeoutMin'] === 60 && S::clean('security', ['timeoutMin' => 60])['trashDays'] === 30, 'a partial patch merges over defaults');
ok(S::clean('security', ['trashDays' => 7], ['timeoutMin' => 10])['timeoutMin'] === 10, 'a partial patch merges over what is stored');
ok(S::clean('security', ['timeoutMin' => '45'])['timeoutMin'] === 45, 'digits sent as text are accepted as numbers');
ok(refused(fn () => S::clean('nope', [])) !== null, 'unknown section refused');
ok(refused(fn () => S::clean('security', ['hacker' => 1])) !== null, 'unknown field refused');
ok(refused(fn () => S::clean('security', ['minPassword' => 7])) !== null && refused(fn () => S::clean('security', ['minPassword' => 65])) !== null, 'password length must be 8 to 64');
ok(refused(fn () => S::clean('security', ['timeoutMin' => -1])) !== null && refused(fn () => S::clean('security', ['timeoutMin' => 1.5])) !== null, 'negative / fractional numbers refused');
ok(refused(fn () => S::clean('security', ['confirmDestructive' => 'yes'])) !== null, 'on/off must be a real boolean');
ok(refused(fn () => S::clean('uploads', ['maxAudioMB' => 2001])) !== null && refused(fn () => S::clean('uploads', ['maxImageMB' => 0])) !== null, 'upload limits keep their ranges');
ok(refused(fn () => S::clean('uploads', ['audioFormats' => []])) !== null && refused(fn () => S::clean('uploads', ['audioFormats' => ['exe']])) !== null, 'at least one KNOWN audio format');
ok(S::clean('uploads', ['audioFormats' => ['mp3', 'mp3', 'opus']])['audioFormats'] === ['mp3', 'opus'], 'duplicate formats collapse');
ok(refused(fn () => S::clean('branding', ['siteName' => 'x'])) !== null, 'platform name needs 2+ characters');
ok(refused(fn () => S::clean('branding', ['supportEmail' => 'not-an-email'])) !== null && S::clean('branding', ['supportEmail' => ''])['supportEmail'] === '', 'support email must be valid, or empty');
ok(refused(fn () => S::clean('branding', ['logo' => 'data:image/svg+xml;base64,PHN2Zz4='])) !== null, 'an svg logo is refused (script risk)');
ok(refused(fn () => S::clean('branding', ['logo' => 'javascript:alert(1)'])) !== null && refused(fn () => S::clean('branding', ['logo' => 'https://evil.example/x.png'])) !== null, 'a logo is only an inline raster image');
ok(S::clean('branding', ['logo' => 'data:image/png;base64,iVBORw0KGgo='])['logo'] !== '', 'a small inline PNG logo is accepted');
ok(refused(fn () => S::clean('branding', ['logo' => 'data:image/png;base64,' . str_repeat('A', 400001)])) !== null, 'a huge logo is refused');
ok(refused(fn () => S::clean('audio', ['downloadQuality' => 'ultra'])) !== null && refused(fn () => S::clean('audio', ['bitrate' => 8])) !== null, 'audio quality keeps its choices and range');
ok(refused(fn () => S::clean('maintenance', ['until' => 'garbage'])) !== null && S::clean('maintenance', ['until' => '2026-12-31T10:00:00.000Z'])['until'] !== '', 'maintenance time must be a date (or empty)');
ok(S::clean('email', ['templates' => ['welcome' => ['subject' => 'Hi', 'body' => 'Salam']]])['templates']['welcome']['body'] === 'Salam', 'a known email template is stored');
ok(refused(fn () => S::clean('email', ['templates' => ['evil' => ['subject' => 'a', 'body' => 'b']]])) !== null && refused(fn () => S::clean('email', ['templates' => ['welcome' => ['subject' => '', 'body' => 'b']]])) !== null, 'unknown template or empty subject refused');
ok(refused(fn () => S::clean('email', ['templates' => ['welcome' => ['subject' => 'a', 'body' => str_repeat('x', 5001)]]])) !== null, 'template body capped');
echo $fails ? "\n$fails FAILED\n" : "\nAll good\n"; exit($fails ? 1 : 0);
