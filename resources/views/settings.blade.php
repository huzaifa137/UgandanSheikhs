@extends('layouts.app', ['active' => ''])

@section('title', 'Settings — Ugandan Sheikhs')

@push('styles')
@verbatim
<style>
  .settings-layout{display:grid;grid-template-columns:220px 1fr;gap:40px;align-items:start;}
  .settings-nav a{display:block;padding:9px 12px;border-radius:8px;font-size:13.5px;font-weight:600;color:var(--text-secondary);}
  .settings-nav a:hover{background:var(--surface-1);color:var(--text-primary);}
  .settings-nav a.active{background:var(--accent-soft);color:var(--accent);}
  .settings-section{display:none;max-width:620px;}
  .settings-section.active{display:block;}
  .settings-section h2{font-size:20px;margin-bottom:6px;}
  .settings-section>p.desc{color:var(--text-secondary);font-size:13.5px;margin-bottom:24px;}
  @media (max-width:860px){.settings-layout{grid-template-columns:1fr;} .settings-nav{display:grid;grid-template-columns:repeat(2,1fr);gap:6px;} .settings-nav a{white-space:normal;text-align:center;background:var(--surface-1);}}
</style>
@endverbatim
@endpush

@push('head')
<script src="{{ asset('js/password-toggle.js') }}" defer></script>
@endpush

@section('content')
        <div class="page-header"><div><h1>Settings</h1><p>Manage your account, playback and privacy preferences.</p></div></div>

        <div class="settings-layout">
          <nav class="settings-nav" id="settings-nav">
            <a data-target="account" class="active">Account</a>
            <a data-target="appearance">Appearance</a>
            <a data-target="audio">Audio Quality</a>
            <a data-target="downloads">Downloads</a>
            <a data-target="playback">Playback</a>
            <a data-target="notifications">Notifications</a>
            <a data-target="privacy">Privacy</a>
            <a data-target="offline">Offline</a>
          </nav>

          <div>
            <section class="settings-section active" data-section="account">
              <h2>Account</h2>
              @if (! $listener)
                <p class="desc">Sign in to manage your profile. Listening and reading need no account.</p>
                <a class="btn btn-primary" href="{{ url('login') }}">Sign In</a>
              @elseif (! $listener->hasVerifiedEmail())
                <p class="desc">Verify your e-mail to edit your profile.</p>
                <a class="btn btn-primary" href="{{ url('verify-email') }}">Verify e-mail</a>
              @else
                <p class="desc">Update your profile information and password.</p>
                <form data-ajax="account" data-wait="Saving…" novalidate>
                  <div class="field"><label for="a-name">Display name</label><input class="input" id="a-name" name="name" value="{{ $listener->name }}" /></div>
                  <div class="field"><label for="a-username">Username</label><input class="input" id="a-username" name="username" autocapitalize="none" value="{{ $listener->username }}" /></div>
                  <div class="field"><label for="a-email">Email</label><input class="input" id="a-email" name="email" type="email" value="{{ $listener->email }}" /></div>
                  <div class="field"><label for="a-password">New password</label><input class="input" id="a-password" name="password" type="password" placeholder="Leave empty to keep the current one" autocomplete="new-password" /></div>
                  <div class="field"><label for="a-confirm">Confirm new password</label><input class="input" id="a-confirm" name="password_confirmation" type="password" autocomplete="new-password" /></div>
                  <div class="field"><label for="a-current">Current password</label><input class="input" id="a-current" name="current_password" type="password" placeholder="Needed to change e-mail or password" autocomplete="current-password" /></div>
                  <button class="btn btn-primary" type="submit">Save Changes</button>
                </form>
              @endif
              @if ($listener)
                <h3 style="margin-top:32px;color:var(--error);">Delete account</h3>
                <p class="desc">Removes your account for good.</p>
                @include('partials.listener.delete-form')
              @endif
            </section>

            <section class="settings-section" data-section="appearance">
              <h2>Appearance</h2><p class="desc">Choose how Ugandan Sheikhs looks on this device.</p>
              <div class="field"><label>Theme</label>
              <div class="theme-picker" role="group" aria-label="Theme">
                <button type="button" class="theme-card" data-theme-set="ocean" aria-pressed="false">
                  <span class="theme-preview tp-ocean"><i class="tp-side"></i><i class="tp-dot"></i><i class="tp-line l1"></i><i class="tp-line l2"></i><i class="tp-line l3"></i><i class="tp-bar"></i><i class="tp-hero"></i><i class="tp-card c1"></i><i class="tp-card c2"></i><i class="tp-card c3"></i></span>
                  <span class="theme-name">Royal Blue<small>Azure glass, calm and modern</small></span>
                  <span class="theme-check"><svg viewBox="0 0 24 24" fill="none"><path d="M5 12.5l4.5 4.5L19 7.5" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                </button>
                <button type="button" class="theme-card" data-theme-set="dark" aria-pressed="false">
                  <span class="theme-preview tp-dark"><i class="tp-side"></i><i class="tp-dot"></i><i class="tp-line l1"></i><i class="tp-line l2"></i><i class="tp-line l3"></i><i class="tp-bar"></i><i class="tp-hero"></i><i class="tp-card c1"></i><i class="tp-card c2"></i><i class="tp-card c3"></i></span>
                  <span class="theme-name">Emerald Night<small>Deep green, easy on the eyes</small></span>
                  <span class="theme-check"><svg viewBox="0 0 24 24" fill="none"><path d="M5 12.5l4.5 4.5L19 7.5" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                </button>
                <button type="button" class="theme-card" data-theme-set="light" aria-pressed="false">
                  <span class="theme-preview tp-light"><i class="tp-side"></i><i class="tp-dot"></i><i class="tp-line l1"></i><i class="tp-line l2"></i><i class="tp-line l3"></i><i class="tp-bar"></i><i class="tp-hero"></i><i class="tp-card c1"></i><i class="tp-card c2"></i><i class="tp-card c3"></i></span>
                  <span class="theme-name">Ivory Light<small>Warm white, bright and clear</small></span>
                  <span class="theme-check"><svg viewBox="0 0 24 24" fill="none"><path d="M5 12.5l4.5 4.5L19 7.5" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                </button>
              </div>
              </div>
              <div class="settings-row" style="border-bottom:none;padding-top:0;">
                <div><div class="label">Match system</div><div class="desc">Switch between Royal Blue and Ivory Light with your device.</div></div>
                <button type="button" class="switch" id="theme-system-switch" aria-label="Match system theme" onclick="Theme.set(Theme.get()==='system' ? document.documentElement.getAttribute('data-theme') : 'system')"></button>
              </div>
              <div class="field"><label>Accent color</label>
                <div class="accent-picker" role="group" aria-label="Accent color">
                  <button type="button" class="accent-swatch swatch-default" data-accent-set="default" aria-pressed="false" title="Theme default" aria-label="Theme default"></button>
                  <button type="button" class="accent-swatch" data-accent-set="coral" aria-pressed="false" title="Coral" aria-label="Coral" style="--swatch:#FF5A4E;"></button>
                  <button type="button" class="accent-swatch" data-accent-set="gold" aria-pressed="false" title="Gold" aria-label="Gold" style="--swatch:#F6B73C;"></button>
                  <button type="button" class="accent-swatch" data-accent-set="blue" aria-pressed="false" title="Sky blue" aria-label="Sky blue" style="--swatch:#5AA9FF;"></button>
                  <button type="button" class="accent-swatch" data-accent-set="green" aria-pressed="false" title="Green" aria-label="Green" style="--swatch:#32C48D;"></button>
                </div>
                <small class="text-tertiary" style="font-size:12px;margin-top:8px;display:block;">Colours buttons, links, highlights and progress bars. “Theme default” uses the colour of the theme you picked.</small>
              </div>
            </section>

            <section class="settings-section" data-section="audio">
              <h2>Audio Quality</h2><p class="desc">Balance sound quality against data usage.</p>
              <div class="field"><label>Streaming quality</label><select class="select"><option>Low (96 kbps)</option><option selected>Normal (160 kbps)</option><option>High (256 kbps)</option><option>Very High (320 kbps)</option></select></div>
              <div class="field"><label>Download quality</label><select class="select"><option>Normal (160 kbps)</option><option selected>High (256 kbps)</option><option>Very High (320 kbps)</option></select></div>
            </section>

            <section class="settings-section" data-section="downloads">
              <h2>Downloads</h2><p class="desc">Control how and where Ugandan Sheikhs saves lectures.</p>
              <div class="settings-row"><div><div class="label">Download over Wi-Fi only</div><div class="desc">Avoid using mobile data for downloads.</div></div><button class="switch on" data-switch></button></div>
              <div class="settings-row"><div><div class="label">Auto-download liked lectures</div><div class="desc">Save lectures you like automatically.</div></div><button class="switch" data-switch></button></div>
              <div class="settings-row"><div><div class="label">Download location</div><div class="desc">/storage/Ugandan Sheikhs/downloads</div></div><button class="btn btn-secondary btn-sm" onclick="toast('Change location dialog opened')">Change</button></div>
              <div class="settings-row"><div><div class="label">Storage management</div><div class="desc">3.8 GB used of 16 GB available.</div></div><a class="btn btn-secondary btn-sm" href="{{ url('downloads') }}">Manage</a></div>
            </section>

            <section class="settings-section" data-section="playback">
              <h2>Playback</h2><p class="desc">Fine-tune how lectures play across Ugandan Sheikhs.</p>
              <div class="settings-row"><div><div class="label">Autoplay</div><div class="desc">Keep lectures playing when your queue ends.</div></div><button class="switch on" data-switch></button></div>
              <div class="settings-row"><div><div class="label">Crossfade</div><div class="desc">Blend the end of one lecture into the next.</div></div><button class="switch" data-switch></button></div>
              <div class="settings-row"><div><div class="label">Normalize volume</div><div class="desc">Keep loudness consistent between lectures.</div></div><button class="switch on" data-switch></button></div>
              <div class="settings-row"><div><div class="label">Mature content</div><div class="desc">Allow lectures marked for mature audiences.</div></div><button class="switch on" data-switch></button></div>
            </section>

            <section class="settings-section" data-section="notifications">
              <h2>Notifications</h2><p class="desc">Choose what Ugandan Sheikhs should notify you about.</p>
              <div class="settings-row"><div><div class="label">New lectures</div><div class="desc">Sheikhs you follow publish new lectures.</div></div><button class="switch on" data-switch></button></div>
              <div class="settings-row"><div><div class="label">Sheikh updates</div><div class="desc">News and announcements from sheikhs.</div></div><button class="switch on" data-switch></button></div>
              <div class="settings-row"><div><div class="label">Collection updates</div><div class="desc">Changes to collections you follow.</div></div><button class="switch" data-switch></button></div>
              <div class="settings-row"><div><div class="label">Comment replies</div><div class="desc">Someone replies to your comment.</div></div><button class="switch on" data-switch></button></div>
            </section>

            <section class="settings-section" data-section="privacy">
              <h2>Privacy</h2><p class="desc">Control what other listeners can see.</p>
              <div class="field"><label>Profile visibility</label><select class="select"><option>Public</option><option>Followers only</option><option>Private</option></select></div>
              <div class="settings-row"><div><div class="label">Show listening activity</div><div class="desc">Let others see what you're playing.</div></div><button class="switch on" data-switch></button></div>
              <div class="settings-row"><div><div class="label">Public collections by default</div><div class="desc">New collections are visible to everyone.</div></div><button class="switch" data-switch></button></div>
            </section>

            <section class="settings-section" data-section="offline">
              <h2>Offline</h2><p class="desc">Manage what's cached for offline listening.</p>
              <div class="card" style="padding:16px;margin-bottom:20px;">
                <div class="flex" style="justify-content:space-between;font-size:13px;font-weight:600;"><span>3.8 GB cached</span><span class="text-secondary">of 16 GB free</span></div>
                <div class="storage-bar"><div class="fill" style="width:24%;"></div></div>
              </div>
              <div class="settings-row"><div><div class="label">Clear cached lectures</div><div class="desc">Frees space but keeps your download list.</div></div><button class="btn btn-danger btn-sm" onclick="toast('Cached music cleared','warning')">Clear Cache</button></div>
              <div class="settings-row"><div><div class="label">Manage offline content</div><div class="desc">Review everything saved to this device.</div></div><a class="btn btn-secondary btn-sm" href="{{ url('offline') }}">Open</a></div>
            </section>
          </div>
        </div>
      
@endsection

@push('scripts')
<script src="{{ asset('js/password-toggle.js') }}" defer></script>
@verbatim
<script>
    initAppPage("");
    document.querySelectorAll("#settings-nav a").forEach(link => {
      link.addEventListener("click", () => {
        document.querySelectorAll("#settings-nav a").forEach(l => l.classList.remove("active"));
        link.classList.add("active");
        document.querySelectorAll(".settings-section").forEach(s => s.classList.toggle("active", s.dataset.section === link.dataset.target));
      });
    });
    document.querySelectorAll("[data-switch]").forEach(sw => {
      sw.addEventListener("click", () => { sw.classList.toggle("on"); toast(sw.classList.contains("on") ? "Setting enabled" : "Setting disabled"); });
    });
  </script>
@endverbatim
@endpush
