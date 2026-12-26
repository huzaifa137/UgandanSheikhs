@extends('layouts.auth')

@section('title', 'Sign In — Ugandan Sheikhs')
@section('quote', '“Learn from Uganda’s sheikhs — anytime, anywhere.”')

@section('content')
        <h1>Welcome back</h1>
        <p>Sign in to keep learning and listening.</p>

        <form onsubmit="return Busy.fake(event,'Signing in…',{toast:'Signed in — redirecting…',href:'index.html'})">
          <div class="field"><label>Email or username</label><input class="input" type="text" placeholder="you@example.com" required /></div>
          <div class="field">
            <label>Password</label>
            <input class="input" type="password" placeholder="••••••••" required />
          </div>
          <div class="flex" style="justify-content:space-between;align-items:center;margin-bottom:22px;">
            <label class="checkbox-row"><input type="checkbox" checked /> Remember me</label>
            <a href="{{ url('forgot-password') }}" style="font-size:12.5px;color:var(--accent);font-weight:600;">Forgot password?</a>
          </div>
          <button class="btn btn-primary" type="submit" style="width:100%;">Sign In</button>
        </form>

        <div class="auth-divider">or continue with</div>
        <div class="social-row">
          <button class="btn btn-secondary" onclick="toast('Google sign-in placeholder')">Google</button>
          <button class="btn btn-secondary" onclick="toast('Apple sign-in placeholder')">Apple</button>
        </div>

        <p style="text-align:center;font-size:13px;color:var(--text-secondary);margin-top:26px;">Don't have an account? <a href="{{ url('register') }}" style="color:var(--accent);font-weight:600;">Create one</a></p>
@endsection
