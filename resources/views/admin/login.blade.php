@extends('layouts.base')

@section('title', 'Admin Sign In — Ugandan Sheikhs')
@section('body-attributes', 'style=background:var(--bg-canvas);')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin.css') }}" />
@endpush
@push('head')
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
      <div style="margin-top:22px;padding-top:18px;border-top:1px solid var(--border-subtle);">
        <div class="small muted" style="margin-bottom:10px;"><strong>Prototype:</strong> there is no password check. Pick a demo account to see that role's admin.</div>
        <div class="role-cards" id="roles"></div>
      </div>
    </div>
  </div>
  <script src="{{ asset('js/data.js') }}"></script>
  <script src="{{ asset('js/icons.js') }}"></script>
  <script src="{{ asset('js/app.js') }}"></script>
  <script src="{{ asset('js/admin-core.js') }}"></script>
@verbatim
<script>
    const $ = (id) => document.getElementById(id);
    $("admin-lock").innerHTML = ICONS.lock;
    const qs = new URLSearchParams(location.search);
    if (qs.get("expired")) { $("expired").hidden = false; $("expired").innerHTML = ICONS.clock + "<div>You were signed out because of inactivity. Please sign in again.</div>"; }
    const next = (qs.get("next") || "dashboard.html").replace(/[^\w.#-]/g, "") || "dashboard.html";
    function go(id) {
      if (!AdminAuth.login(id)) return toast("That account is disabled", "warning");
      const m = AdminAuth.me(), page = next.split("#")[0].replace(".html", "");
      toast(`Signed in as ${m.name}`, "success");
      setTimeout(() => { location.href = AdminAuth.canPage(page) ? next : "dashboard.html"; }, 450);
    }
    $("login-form").addEventListener("submit", (e) => {
      e.preventDefault(); $("e-email").textContent = $("e-pw").textContent = "";
      const email = $("email").value.trim().toLowerCase(), pw = $("pw").value;
      if (!/^\S+@\S+\.\S+$/.test(email)) return ($("e-email").textContent = "Enter your email address.");
      if (!pw) return ($("e-pw").textContent = "Enter your password.");
      const m = AdminAuth.staff().find((s) => s.email.toLowerCase() === email);
      if (!m) return ($("e-email").textContent = "No staff account uses that email.");
      go(m.id);
    });
    $("roles").innerHTML = AdminAuth.staff().filter((s) => s.status === "Active").map((s) => `<button type="button" class="role-card" data-id="${s.id}"><img class="avatar-sm" src="${AVATAR(s.name, 80)}" alt="" /><span><b>${escapeHTML(s.name)}</b><span>${escapeHTML(ROLES[s.role].label)} · ${escapeHTML(ROLES[s.role].desc)}</span></span></button>`).join("");
    $("roles").addEventListener("click", (e) => { const b = e.target.closest("[data-id]"); if (b) go(b.dataset.id); });
  </script>
@endverbatim
@endsection
