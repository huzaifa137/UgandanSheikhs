@extends('layouts.auth')

@section('title', 'Create Account — Ugandan Sheikhs')
@section('quote', '“Your daily reminders, lectures and series in one place.”')

@section('content')
        <h1>Create your account</h1>
        <p>Join a community built around beneficial knowledge.</p>

        <form data-ajax="register" data-wait="Creating account…" novalidate>
          <div class="field"><label for="name">Full name</label><input class="input" id="name" name="name" type="text" autocomplete="name" placeholder="Jane Doe" required /></div>
          <div class="field"><label for="username">Username</label><input class="input" id="username" name="username" type="text" autocomplete="username" autocapitalize="none" placeholder="janedoe" required /></div>
          <div class="field"><label for="email">Email</label><input class="input" id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" required /></div>
          <div class="field"><label for="password">Password</label><input class="input" id="password" name="password" type="password" autocomplete="new-password" placeholder="At least 8 characters" required /></div>
          <div class="field"><label for="password_confirmation">Confirm password</label><input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="••••••••" required /></div>
          <label class="checkbox-row" style="margin-bottom:22px;"><input type="checkbox" name="terms" required /> <span>I agree to the <a href="{{ url('terms') }}" target="_blank" style="color:var(--accent);">Terms of Service</a> and <a href="{{ url('privacy') }}" target="_blank" style="color:var(--accent);">Privacy Policy</a></span></label>
          <button class="btn btn-primary" type="submit" style="width:100%;">Create Account</button>
        </form>

        <p style="text-align:center;font-size:13px;color:var(--text-secondary);margin-top:26px;">Already have an account? <a href="{{ url('login') }}" style="color:var(--accent);font-weight:600;">Sign in</a></p>
@endsection
