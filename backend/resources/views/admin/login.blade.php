<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Log in · Ugandan Sheikhs</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0b1d1a;color:#eaf5f1;font:15px system-ui,sans-serif}
form{background:#12302b;border:1px solid #1f4a42;border-radius:14px;padding:24px;width:min(360px,92vw)}h1{margin:0 0 12px;font-size:20px}
label{display:block;margin:12px 0 4px;color:#9bb8b0;font-size:13px}input[type=email],input[type=password]{width:100%;padding:10px;border-radius:8px;border:1px solid #1f4a42;background:#0b1d1a;color:#eaf5f1;font:inherit}
button{margin-top:16px;width:100%;background:#14b88a;color:#04201a;border:0;border-radius:8px;padding:10px;font:inherit;font-weight:700;cursor:pointer}.err{color:#ff8b83;margin-top:10px}</style></head>
<body><form method="post" action="{{ url('/login') }}">@csrf<h1>Ugandan Sheikhs · Admin</h1>
<label>Email</label><input type="email" name="email" value="{{ old('email') }}" required autofocus>
<label>Password</label><input type="password" name="password" required>
<label><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
@error('email')<div class="err">{{ $message }}</div>@enderror
<button type="submit">Log in</button></form></body></html>
