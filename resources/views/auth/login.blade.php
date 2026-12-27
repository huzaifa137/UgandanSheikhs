@extends('layouts.auth')

@section('title', 'Sign In — Ugandan Sheikhs')
@section('quote', '“Learn from Uganda’s sheikhs — anytime, anywhere.”')

@section('content')
        <h1>Welcome back</h1>
        <p>Sign in to keep learning and listening.</p>

        <form data-ajax="login" data-wait="Signing in…" novalidate>
          <div class="field"><label for="email">Email or username</label><input class="input" id="email" name="email" type="text" autocomplete="username" placeholder="you@example.com" required /></div>
          <div class="field">
            <label for="password">Password</label>
            <input class="input" id="password" name="password" type="password" autocomplete="current-password" placeholder="••••••••" required />
          </div>
          <div class="flex" style="justify-content:space-between;align-items:center;margin-bottom:22px;">
            <label class="checkbox-row"><input type="checkbox" name="remember" checked /> Remember me</label>
            <a href="{{ url('forgot-password') }}" style="font-size:12.5px;color:var(--accent);font-weight:600;">Forgot password?</a>
          </div>
          <button class="btn btn-primary" type="submit" style="width:100%;">Sign In</button>
        </form>

        <p style="text-align:center;font-size:13px;color:var(--text-secondary);margin-top:26px;">Don't have an account? <a href="{{ url('register') }}" style="color:var(--accent);font-weight:600;">Create one</a></p>
@endsection
