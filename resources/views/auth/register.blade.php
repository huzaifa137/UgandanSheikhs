@extends('layouts.auth')

@section('title', 'Create Account — Ugandan Sheikhs')
@section('quote', '“Your daily reminders, lectures and series in one place.”')

@section('content')
        <h1>Create your account</h1>
        <p>Join a community built around beneficial knowledge.</p>

        <form onsubmit="return Busy.fake(event,'Creating account…',{toast:'Account created — check your email to verify',href:'verify-email'})">
          <div class="field"><label>Full name</label><input class="input" type="text" placeholder="Jane Doe" required /></div>
          <div class="field"><label>Username</label><input class="input" type="text" placeholder="janedoe" required /></div>
          <div class="field"><label>Email</label><input class="input" type="email" placeholder="you@example.com" required /></div>
          <div class="field"><label>Password</label><input class="input" type="password" placeholder="••••••••" required /></div>
          <div class="field"><label>Confirm password</label><input class="input" type="password" placeholder="••••••••" required /></div>
          <label class="checkbox-row" style="margin-bottom:22px;"><input type="checkbox" required /> I agree to the Terms of Service and Privacy Policy</label>
          <button class="btn btn-primary" type="submit" style="width:100%;">Create Account</button>
        </form>

        <p style="text-align:center;font-size:13px;color:var(--text-secondary);margin-top:26px;">Already have an account? <a href="{{ url('login') }}" style="color:var(--accent);font-weight:600;">Sign in</a></p>
@endsection
