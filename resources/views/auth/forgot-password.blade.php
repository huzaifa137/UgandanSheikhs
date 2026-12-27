@extends('layouts.auth')

@section('title', 'Forgot Password — Ugandan Sheikhs')
@section('quote', '“Back in a moment — your lectures are waiting.”')

@section('content')
        <h1>Reset your password</h1>
        <p>Enter the email on your account and we'll send a reset link.</p>
        <form data-ajax="forgot-password" data-wait="Sending…" novalidate>
          <div class="field"><label for="email">Email</label><input class="input" id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" required /></div>
          <button class="btn btn-primary" type="submit" style="width:100%;">Send Reset Link</button>
        </form>
        <p style="text-align:center;font-size:13px;color:var(--text-secondary);margin-top:26px;"><a href="{{ url('login') }}" style="color:var(--accent);font-weight:600;">Back to sign in</a></p>
@endsection

