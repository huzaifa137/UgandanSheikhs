@extends('layouts.app', ['active' => ''])

@section('title', 'Terms of Service — Ugandan Sheikhs')

@section('content')
  <div class="settings-section active" style="max-width:68ch;line-height:1.7;">
    <h2>Terms of Service</h2><p class="desc">Last updated 27 December 2026.</p>
    <h3 style="margin:22px 0 6px;">Using Ugandan Sheikhs</h3>
    <p>The lectures and books are shared for personal learning. Do not sell them, or upload or republish them elsewhere, without permission from their owner.</p>
    <h3 style="margin:22px 0 6px;">Your account</h3>
    <p>Give accurate details and keep your password to yourself. You are responsible for what is done with your account.</p>
    <h3 style="margin:22px 0 6px;">Conduct</h3>
    <p>Be respectful in anything you post. We may remove content, or suspend accounts that abuse the service or other people.</p>
    <h3 style="margin:22px 0 6px;">Availability</h3>
    <p>The service is provided as it is. It may change or be unavailable at times.</p>
    <h3 style="margin:22px 0 6px;">Contact</h3>
    <p>For questions, or if content here is yours and should be removed, write to <a href="mailto:{{ config('app.support_email') }}" style="color:var(--accent);">{{ config('app.support_email') }}</a>.</p>
  </div>
@endsection

@push('scripts')
<script>initAppPage("");</script>
@endpush
