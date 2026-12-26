@extends('layouts.auth')

@section('title', 'Forgot Password — Ugandan Sheikhs')
@section('quote', '“Back in a moment — your lectures are waiting.”')

@section('content')
        <h1>Reset your password</h1>
        <p>Enter the email on your account and we'll send a reset link.</p>
        <div id="fp-request">
        <form id="fp-real-form" onsubmit="return Busy.fake(event,'Sending…',{then:function(){document.getElementById('fp-request').style.display='none';document.getElementById('fp-sent').style.display='block';}})">
          <div class="field"><label>Email</label><input class="input" type="email" placeholder="you@example.com" required /></div>
          <button class="btn btn-primary" type="submit" style="width:100%;" id="fp-submit">Send Reset Link</button>
        </form>
        </div>
        <div id="fp-sent" style="display:none;text-align:center;padding:24px 0;">
          <div class="icon-wrap" style="width:52px;height:52px;border-radius:50%;background:var(--success-soft);color:var(--success);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;"></div>
          <p style="font-size:14px;">Check your inbox — we've sent a reset link.</p>
        </div>
        <p style="text-align:center;font-size:13px;color:var(--text-secondary);margin-top:26px;"><a href="{{ url('login') }}" style="color:var(--accent);font-weight:600;">Back to sign in</a></p>
@endsection

@push('scripts')
<script src="{{ asset('js/icons.js') }}"></script>
@verbatim
<script>document.querySelector("#fp-sent .icon-wrap").innerHTML = ICONS.check;</script>
@endverbatim
@endpush
