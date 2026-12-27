@extends('layouts.app', ['active' => ''])

@section('title', 'Privacy Policy — Ugandan Sheikhs')

@section('content')
  <div class="settings-section active" style="max-width:68ch;line-height:1.7;">
    <h2>Privacy Policy</h2><p class="desc">Last updated 27 December 2026.</p>
    <h3 style="margin:22px 0 6px;">What we collect</h3>
    <p>You can listen and read without an account. If you create one, we store your name, username, e-mail address and a scrambled (hashed) form of your password.</p>
    <p>To run the site, the server keeps your IP address, browser type and last activity for signed-in and visiting sessions, and may record errors in its logs.</p>
    <h3 style="margin:22px 0 6px;">What stays on your device</h3>
    <p>Cookies keep you signed in and protect forms. Your browser also stores choices such as the theme. We do not use advertising or tracking cookies.</p>
    <h3 style="margin:22px 0 6px;">How we use it</h3>
    <p>Only to run your account, send account e-mails (verification and password reset) and keep the service secure. We do not sell your information. Our hosting and e-mail providers handle it on our behalf.</p>
    <h3 style="margin:22px 0 6px;">Your choices</h3>
    <p>You can change your details in Settings, or <a href="{{ url('delete-account') }}" style="color:var(--accent);">delete your account</a> at any time. Copies in server logs or backups are removed as those are rotated.</p>
    <h3 style="margin:22px 0 6px;">Contact</h3>
    <p><a href="mailto:{{ config('app.support_email') }}" style="color:var(--accent);">{{ config('app.support_email') }}</a></p>
  </div>
@endsection

@push('scripts')
<script>initAppPage("");</script>
@endpush
