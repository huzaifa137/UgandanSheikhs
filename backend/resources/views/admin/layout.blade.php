<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Admin') · Ugandan Sheikhs</title>
<style>
:root{--bg:#0b1d1a;--card:#12302b;--line:#1f4a42;--fg:#eaf5f1;--mut:#9bb8b0;--acc:#14b88a;--bad:#e5645b}
*{box-sizing:border-box}body{margin:0;font:15px/1.5 system-ui,sans-serif;background:var(--bg);color:var(--fg)}
header{display:flex;gap:12px;align-items:center;justify-content:space-between;padding:12px 20px;border-bottom:1px solid var(--line);flex-wrap:wrap}
header b{font-size:17px}main{max-width:1000px;margin:0 auto;padding:20px}
a{color:var(--acc)}table{width:100%;border-collapse:collapse}th,td{padding:9px 8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
th{color:var(--mut);font-weight:600;font-size:13px}.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:16px;overflow-x:auto}
button,.btn{background:var(--acc);color:#04201a;border:0;border-radius:8px;padding:8px 14px;font:inherit;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}
.ghost{background:transparent;color:var(--fg);border:1px solid var(--line)}.danger{background:var(--bad);color:#fff}
input,select,textarea{width:100%;padding:9px;border-radius:8px;border:1px solid var(--line);background:#0b1d1a;color:var(--fg);font:inherit}
label{display:block;margin:12px 0 4px;color:var(--mut);font-size:13px}.row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.ok,.err{padding:10px 14px;border-radius:8px;margin-bottom:14px;white-space:pre-wrap}.ok{background:#0f3d33;border:1px solid var(--acc)}.err{background:#3d1b19;border:1px solid var(--bad)}
.tag{font-size:12px;padding:2px 8px;border-radius:99px;border:1px solid var(--line)}.pub{color:var(--acc)}.draft{color:#e6b84d}
form.inline{display:inline}@media(max-width:600px){.row{grid-template-columns:1fr}}
</style></head><body>
<header><b>Ugandan Sheikhs · Admin</b>
<span style="display:flex;gap:8px;flex-wrap:wrap">
<form method="post" action="{{ route('admin.export') }}" class="inline">@csrf<button type="submit">Export catalog</button></form>
<form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="ghost" type="submit">Log out</button></form></span></header>
<main>
@if(session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
@if(session('err'))<div class="err">{{ session('err') }}</div>@endif
@if($errors->any())<div class="err">@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>@endif
@yield('content')
</main></body></html>
