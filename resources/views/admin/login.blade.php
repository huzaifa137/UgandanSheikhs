@extends('layouts.base')

@section('title', 'Admin Sign In — Ugandan Sheikhs')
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
      <span class="logo-mark" style="width:72px;height:72px;margin:0 auto 14px;"><img class="logo-blue" src="{{ asset('img/logo-mark-blue.png') }}" alt="" /><img class="logo-green" src="{{ asset('img/logo-mark-green.png') }}" alt="" /></span>
      <div class="flex items-center gap-8" style="margin-bottom:8px;">
        <span style="width:26px;height:26px;border-radius:6px;background:var(--surface-3);display:flex;align-items:center;justify-content:center;" id="admin-lock"></span>
        <span class="eyebrow" style="color:var(--text-secondary);">Admin Console</span>
      </div>
      <h1 style="font-size:22px;margin-bottom:6px;">Sign in to the admin</h1>
      <div class="hint-box warn" id="expired" hidden></div>
      <p class="text-secondary" style="font-size:13.5px;margin-bottom:18px;">Restricted access. Sign in with your staff account.</p>
      <form id="login-form" novalidate>
        <div class="field"><label for="email">Email</label><input class="input" id="email" type="email" autocomplete="username" placeholder="you@ugandansheikhs.dev" required /><span class="field-hint field-err" id="e-email"></span></div>
        <div class="field"><label for="pw">Password</label><input class="input" id="pw" type="password" autocomplete="current-password" placeholder="••••••••" required /><span class="field-hint field-err" id="e-pw"></span></div>
        <button class="btn btn-primary" type="submit" style="width:100%;">Sign in to dashboard</button>
      </form>
    </div>
  </div>
  <script src="{{ asset('js/icons.js') }}"></script>
@verbatim
<script>
    const $ = (id) => document.getElementById(id);
    $("admin-lock").innerHTML = ICONS.lock;
    try { localStorage.removeItem("us_admin_session"); } catch {}
    const qs = new URLSearchParams(location.search);
    if (qs.get("expired")) { $("expired").hidden = false; $("expired").innerHTML = ICONS.clock + "<div>You were signed out because of inactivity. Please sign in again.</div>"; }
    const button = $("login-form").querySelector("button");
    $("login-form").addEventListener("submit", async (e) => {
      e.preventDefault(); $("e-email").textContent = $("e-pw").textContent = "";
      const email = $("email").value.trim(), pw = $("pw").value;
      if (!/^\S+@\S+\.\S+$/.test(email)) return ($("e-email").textContent = "Enter your email address.");
      if (!pw) return ($("e-pw").textContent = "Enter your password.");
      Busy.on(button, "Signing in…");
      let res, data = {};
      try {
        res = await fetch("login", { method: "POST", credentials: "same-origin", headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify({ email, password: pw, next: qs.get("next") || "" }) });
        data = await res.json().catch(() => ({}));
      } catch { Busy.off(button); return ($("e-email").textContent = "No connection. Please try again."); }
      if (res.ok) return location.replace(data.redirect);
      if (res.status === 419) return location.reload();     // the page was open too long
      Busy.off(button);
      $("e-email").textContent = res.status === 429 ? "Too many attempts. Wait a minute and try again." : (data.errors?.email?.[0] || "Sign-in failed. Please try again.");
    });
  </script>
@endverbatim
@endsection
