@extends('layouts.admin', ['active' => 'users', 'heading' => 'Users'])

@section('title', 'Users — Ugandan Sheikhs Admin')

@section('content')
      <main class="admin-content">
        <div class="page-header">
          <div><h1 style="font-size:22px;">Users</h1><p>Listeners on the platform: status, warnings and activity.</p></div>
        </div>
        <div id="table"></div>

      
      </main>
@endsection

@push('scripts')
@verbatim
<script>

    initAdminPage("users", "Users");
    const $ = (id) => document.getElementById(id);
    const warnsOf = (u) => Mod.warnings(u.name);
    const commentsOf = (u) => COMMENTS.filter((c) => c.user === u.name && !c._del);
    const canWarn = AdminAuth.can("users.warn"), canSuspend = AdminAuth.can("users.suspend");
    const templates = ["Please keep comments respectful and on topic.", "Please do not post links or advertising.", "Your comment broke our community guidelines."];

    const table = new DataTable({
      el: $("table"), id: "users", kind: "user", exportName: "users",
      rows: () => Admin.visible("user"),
      search: (r) => `${r.name} ${r.email}`, searchPlaceholder: "Search name or email…",
      defaultSort: { key: "name", dir: "asc" },
      emptyTitle: "No users", emptyBody: "Listeners appear here when they register.",
      tabs: { options: [{ v: "all", l: "All" }, { v: "act", l: "Active", test: (r) => r.status === "Active" }, { v: "sus", l: "Suspended", test: (r) => r.status === "Suspended" }, { v: "warn", l: "Warned", test: (r) => warnsOf(r).length > 0 }] },
      filters: [
        { key: "activity", label: "Activity", all: "Activity: any", options: [{ v: "comments", l: "Has commented" }, { v: "downloads", l: "Has downloaded" }, { v: "quiet", l: "No activity" }], test: (r, v) => (v === "comments" ? r.comments > 0 : v === "downloads" ? r.downloads > 0 : r.comments === 0 && r.downloads === 0) },
        { key: "joined", label: "Joined", all: "Joined: any", options: () => [...new Set(ADMIN_USERS.map((u) => u.joined))], test: (r, v) => r.joined === v },
      ],
      columns: [
        { key: "name", label: "User", sort: (r) => r.name, render: (r) => `<div class="dt-cell-main"><img src="${r.avatar}" alt="" style="border-radius:50%;" /><div style="min-width:0;"><span class="t">${esc(r.name)}</span><span class="s">${esc(r.email)}</span></div></div>` },
        { key: "joined", label: "Joined", sort: (r) => r.joined, render: (r) => `<span class="text-secondary">${esc(r.joined)}</span>` },
        { key: "playlists", label: "Collections", sort: (r) => r.playlists, render: (r) => r.playlists },
        { key: "downloads", label: "Downloads", sort: (r) => r.downloads, render: (r) => r.downloads },
        { key: "comments", label: "Comments", sort: (r) => r.comments, render: (r) => r.comments },
        { key: "warnings", label: "Warnings", sort: (r) => warnsOf(r).length, render: (r) => { const n = warnsOf(r).length; return n ? `<span class="badge badge-warning">${n}</span>` : '<span class="text-tertiary">0</span>'; } },
        { key: "status", label: "Status", sort: (r) => r.status, render: (r) => adminBadge(r.status) },
      ],
      actions: [
        { id: "open", icon: "panel", title: "Open profile", run: (r, t) => t.openAt(t._rows.findIndex((x) => x.id === r.id)) },
        { id: "del", icon: "trash", title: "Delete user", danger: true, perm: "users.delete", run: (r) => del([r.id]) },
      ],
      bulk: [
        { id: "warn", label: "Send warning", icon: "alertTriangle", perm: "users.warn", run: async (ids, rows) => { const r = await warnPrompt(rows.length === 1 ? rows[0].name : `${rows.length} users`); if (!r) return false; rows.forEach((u) => Mod.warn(u.name, r)); toast(`Warning recorded for ${rows.length} user${rows.length === 1 ? "" : "s"}`, "success"); } },
        { id: "sus", label: "Suspend", icon: "lock", perm: "users.suspend", confirm: (n) => ({ title: `Suspend ${n} user${n === 1 ? "" : "s"}?`, body: "They can't sign in, comment or download until reinstated. Their data is kept." }), run: (ids) => { ids.forEach((id) => Admin.patch("user", id, { status: "Suspended" }, { action: "Suspended" })); toast("Suspended", "success"); } },
        { id: "act", label: "Reinstate", icon: "check", perm: "users.suspend", run: (ids) => { ids.forEach((id) => Admin.patch("user", id, { status: "Active" }, { action: "Reinstated" })); toast("Reinstated", "success"); } },
        { id: "del", label: "Delete", icon: "trash", danger: true, perm: "users.delete", run: (ids) => del(ids).then((ok) => ok !== false) },
      ],
      onOpen: (r, ctx) => openPanel(r, ctx),
    });

    async function del(ids) {
      if (!(await Confirm.ask({ title: `Delete ${ids.length === 1 ? "this account" : `${ids.length} accounts`} for good?`, body: "This cannot be undone.", confirmText: "Delete", tone: "danger" }))) return false;
      for (const id of ids) {
        const res = await AdminApi("DELETE", `catalog/user/${id}`);
        if (!res.ok) { toast(res.data.message || "That was not deleted.", "warning"); return false; }
        Admin.collection("user").splice(Admin.collection("user").findIndex((u) => u.id === id), 1);
      }
      toast("Deleted", "success"); table.refresh(); return true;
    }
    async function warnPrompt(who) {
      return Confirm.prompt({ title: `Warn ${who}`, label: "Message", multiline: true, value: templates[0], confirmText: "Record warning", body: "The warning is kept on their profile and sent with the “Comment warning” email template." });
    }

    function openPanel(r, ctx) {
      const w = warnsOf(r), cs = commentsOf(r).slice(0, 4);
      const canEdit = canSuspend || AdminAuth.can("users.manage");
      Panel.open({
        title: r.name, subtitle: r.email, img: r.avatar, badges: adminBadge(r.status) + (w.length ? `<span class="badge badge-warning">${w.length} warning${w.length === 1 ? "" : "s"}</span>` : ""),
        readOnly: !canEdit, nav: { index: ctx.index, count: ctx.count, go: ctx.go },
        deleteText: "Delete user", onDelete: AdminAuth.can("users.delete") ? async () => { if (await del([r.id])) Panel.close(true); } : null,
        intro: `<div class="panel-stats" style="margin-bottom:18px;"><div class="panel-stat"><b>${r.playlists}</b><span>Collections</span></div><div class="panel-stat"><b>${r.downloads}</b><span>Downloads</span></div><div class="panel-stat"><b>${r.comments}</b><span>Comments</span></div></div>`,
        values: { status: r.status, note: r.note || "" },
        sections: [
          { title: "Account", fields: [
            { key: "status", label: "Status", type: "select", options: ["Active", "Suspended"], hint: "Suspended users cannot sign in, comment or download." },
            { key: "note", label: "Internal note", type: "textarea", rows: 3, max: 500, hint: "Only staff can see this." },
          ] },
          { title: `Warnings (${w.length})`, html: w.length ? `<div class="panel-list">${w.map((x) => `<div class="panel-list-item">${esc(x.reason)}<small>${esc(AdminFmt.when(x.at))} · by ${esc(x.by)}</small></div>`).join("")}</div>` : '<p class="small muted">No warnings on record.</p>' },
          { title: "Recent comments", html: cs.length ? `<div class="panel-list">${cs.map((c) => `<div class="panel-list-item">${Mod.highlight(c.body)}<small>${esc(c.time)} · ${esc(c.status)}</small></div>`).join("")}</div>` : '<p class="small muted">No comments.</p>' },
        ],
        actions: [
          ...(canWarn ? [{ label: "Send warning", icon: "alertTriangle", run: async () => { const m = await warnPrompt(r.name); if (!m) return; Mod.warn(r.name, m); toast("Warning recorded", "success"); table.refresh(); ctx.go(table._rows.findIndex((x) => x.id === r.id)); } }] : []),
          ...(AdminAuth.can("users.manage") ? [{ label: "Reset password", icon: "mail", run: async () => { if (await Confirm.ask({ title: "Email a password reset link?", body: `A reset link goes to <strong>${esc(r.email)}</strong> using the “Password reset” template.`, confirmText: "Send link", tone: "primary" })) { Audit.log({ action: "Sent password reset", kind: "user", id: r.id, label: r.name, detail: r.email }); toast("Reset email queued (prototype: nothing is really sent)", "success"); } } }] : []),
        ],
        onSave: async (v) => {
          if (v.status !== r.status && v.status === "Suspended" && !(await Confirm.ask({ title: `Suspend ${r.name}?`, body: "They will not be able to sign in until you reinstate them.", confirmText: "Suspend", tone: "danger" }))) return false;
          Admin.patch("user", r.id, { status: v.status, note: v.note });
          toast("User saved", "success"); table.refresh(); ctx.go(table._rows.findIndex((x) => x.id === r.id));
        },
      });
    }

  </script>
@endverbatim
@endpush
