@extends('layouts.auth')

@section('title', 'Reset Password — Ugandan Sheikhs')
@section('quote', '“A fresh password, and your library is right where you left it.”')

@section('content')
        <h1>Set a new password</h1>
        <p>Choose a strong password you haven't used before.</p>
        <form onsubmit="return Busy.fake(event,'Updating…',{toast:'Password updated — redirecting…',href:'login'})">
          <div class="field"><label>New password</label><input class="input" type="password" placeholder="••••••••" required /></div>
          <div class="field"><label>Confirm new password</label><input class="input" type="password" placeholder="••••••••" required /></div>
          <button class="btn btn-primary" type="submit" style="width:100%;">Update Password</button>
        </form>
@endsection

@push('scripts')
<script src="{{ asset('js/icons.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>

@endpush
