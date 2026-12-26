<div id="shell-overlays">
  <div class="overlay" id="overlay"></div>

  <div class="drawer" id="notif-drawer">
    <div class="drawer-head">
      <h3 style="font-size:17px;">Notifications</h3>
      <button class="icon-btn" onclick="closeModals()">@icon('x')</button>
    </div>
    <div class="tabs" id="notif-tabs" style="margin:14px 20px 0;">
      <button class="tab active" data-filter="all">All</button>
      <button class="tab" data-filter="lectures">Lectures</button>
      <button class="tab" data-filter="social">Social</button>
      <button class="tab" data-filter="system">System</button>
    </div>
    <div class="drawer-body" id="notif-list"></div>
    <div style="padding:14px 20px;border-top:1px solid var(--border-subtle);">
      <button class="btn btn-secondary" style="width:100%;" onclick="toast('All notifications marked as read')">Mark all as read</button>
    </div>
  </div>

  <div class="drawer" id="queue-drawer">
    <div class="drawer-head">
      <h3 style="font-size:17px;">Queue</h3>
      <button class="icon-btn" onclick="closeModals()">@icon('x')</button>
    </div>
    <div class="drawer-body">
      <div class="nav-group-label">Now Playing</div>
      <div style="display:flex;gap:10px;align-items:center;padding:8px 0 16px;">
        <img data-now-art alt="" style="width:44px;height:44px;border-radius:6px;object-fit:cover;" />
        <div><div style="font-size:13.5px;font-weight:600;color:var(--accent);" data-now-title></div><div style="font-size:12px;color:var(--text-secondary);" data-now-artist></div></div>
      </div>
      <div class="nav-group-label">Next Up</div>
      <div id="queue-list"></div>
    </div>
  </div>

  <div class="modal" id="create-playlist-modal">
    <div class="modal-head"><h3>Create Collection</h3><button class="icon-btn" onclick="closeModals()">@icon('x')</button></div>
    <div class="field"><label>Collection name</label><input class="input" id="new-collection-name" placeholder="e.g. Friday Reminders" /></div>
    <div class="field"><label>Description</label><textarea class="textarea" placeholder="What's this collection about?"></textarea></div>
    <p class="private-note">@icon('lock')<span>Collections you create are private. Only you can see and open them.</span></p>
    <div class="modal-actions">
      <button class="btn btn-ghost" onclick="closeModals()">Cancel</button>
      <button class="btn btn-primary" onclick="createCollectionFromModal()">Create Collection</button>
    </div>
  </div>

</div>
