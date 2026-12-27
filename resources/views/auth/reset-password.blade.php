@extends('layouts.auth')

@section('title', 'Reset Password — Ugandan Sheikhs')
@section('quote', '“A fresh password, and your library is right where you left it.”')

@section('content')
        <h1>Set a new password</h1>
        <p>Choose a strong password you haven't used before.</p>
        <form data-ajax="reset-password" data-wait="Updating…" novalidate>
          <input type="hidden" name="token" value="{{ request()->query('token') }}" />
          <input type="hidden" name="email" value="{{ request()->query('email') }}" />
          <div class="field"><label for="password">New password</label><input class="input" id="password" name="password" type="password" autocomplete="new-password" placeholder="At least 8 characters" required /></div>
          <div class="field"><label for="password_confirmation">Confirm new password</label><input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="••••••••" required /></div>
          <button class="btn btn-primary" type="submit" style="width:100%;">Update Password</button>
        </form>
@endsection

@push('scripts')
<script src="{{ asset('js/icons.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>

@endpush
