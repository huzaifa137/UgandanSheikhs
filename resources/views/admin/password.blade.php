@extends('layouts.base')

@section('title', 'Change password — Ugandan Sheikhs Admin')
@section('body-attributes', 'style=background:var(--bg-canvas);')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin.css') }}" />
@endpush
@push('head')
<meta name="csrf-token" content="{{ csrf_token() }}" />
<script src="{{ asset('js/password-toggle.js') }}" defer></script>
@endpush

@section('body')
  <div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;">
    <div class="card" style="width:100%;max-width:440px;padding:32px;">
      <span class="eyebrow" style="color:var(--text-secondary);">Admin Console</span>
      <h1 style="font-size:22px;margin:8px 0 6px;">Change password</h1>
      <p class="text-secondary" style="font-size:13.5px;margin-bottom:18px;">
        {{ $staff->must_change_password ? 'You are using a temporary password. Choose your own to continue.' : 'Signed in as '.$staff->email.'.' }}
      </p>
      <form id="pw-form" novalidate>
        <div class="field"><label for="current">Current password</label><input class="input" id="current" type="password" autocomplete="current-password" required /><span class="field-hint field-err" id="e-current"></span></div>
        <div class="field"><label for="password">New password</label><input class="input" id="password" type="password" autocomplete="new-password" required /><span class="field-hint">At least {{ config('staff.min_password') }} characters.</span><span class="field-hint field-err" id="e-password"></span></div>
        <div class="field"><label for="password_confirmation">New password again</label><input class="input" id="password_confirmation" type="password" autocomplete="new-password" required /></div>
        <button class="btn btn-primary" type="submit" style="width:100%;">Save new password</button>
      </form>
      <div class="flex" style="justify-content:space-between;margin-top:18px;">
        @unless ($staff->must_change_password)
          <a class="link-btn" href="{{ url('admin/dashboard') }}">Back to dashboard</a>
        @endunless
        <button type="button" class="link-btn" id="signout">Sign out</button>
      </div>
    </div>
  </div>
@verbatim
<script>
    const $ = (id) => document.getElementById(id);
    const send = async (url, body) => {
      const res = await fetch(url, { method: "POST", credentials: "same-origin", headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify(body) });
      if (res.status === 401 || res.status === 419) { location.replace("login?expired=1"); return new Promise(() => {}); }
      return { res, data: await res.json().catch(() => ({})) };
    };
    $("signout").addEventListener("click", async () => { const { data } = await send("logout", {}); location.replace(data.redirect || "login"); });
    $("pw-form").addEventListener("submit", async (e) => {
      e.preventDefault(); $("e-current").textContent = $("e-password").textContent = "";
      const button = e.target.querySelector("button[type=submit]"); Busy.on(button, "Saving…");
      try {
        const { res, data } = await send("password", { current: $("current").value, password: $("password").value, password_confirmation: $("password_confirmation").value });
        if (res.ok) return location.replace(data.redirect);
        $("e-current").textContent = data.errors?.current?.[0] || "";
        $("e-password").textContent = data.errors?.password?.[0] || (data.errors ? "" : res.status === 429 ? "Too many attempts. Wait a minute." : "That didn't work. Please try again.");
      } catch { $("e-password").textContent = "No connection. Please try again."; }
      Busy.off(button);
    });
  </script>
@endverbatim
@endsection
