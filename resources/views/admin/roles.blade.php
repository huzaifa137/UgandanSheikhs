@extends('layouts.admin', ['active' => 'roles', 'heading' => 'Staff & roles'])

@section('title', 'Staff & roles — Ugandan Sheikhs Admin')

@section('content')
      <main class="admin-content">
        <div class="page-header">
          <div><h1 style="font-size:22px;">Staff &amp; roles</h1><p>Who can sign in to the admin and what each role is allowed to do.</p></div>
          <button class="btn btn-primary" id="invite-btn"></button>
        </div>
        <div id="table"></div>

        <div class="a-card" style="margin-top:28px;">
          <h2>What each role can do</h2><p class="desc">Sheikh accounts only ever see their own lectures, series, books, comments and statistics.</p>
          <div style="overflow-x:auto;"><table class="data-table" id="matrix" style="min-width:560px;"></table></div>
        </div>
        <div class="modal modal-md" id="invite-modal" role="dialog" aria-modal="true" aria-labelledby="inv-title">
          <div class="modal-head"><h3 id="inv-title">Add staff member</h3><button class="icon-btn" id="inv-close" aria-label="Close" onclick="closeModals()"></button></div>
          <div class="field"><label for="i-name">Full name *</label><input class="input" id="i-name" /><span class="field-hint field-err" id="e-name"></span></div>
          <div class="field"><label for="i-email">Email *</label><input class="input" id="i-email" type="email" /><span class="field-hint field-err" id="e-email"></span></div>
          <div class="field"><label for="i-role">Role</label><select class="select" id="i-role"></select><span class="field-hint" id="i-role-desc"></span></div>
          <div class="field" id="i-sheikh-wrap" hidden><label for="i-sheikh">Which sheikh is this account for? *</label><select class="select" id="i-sheikh"></select><span class="field-hint field-err" id="e-sheikh"></span></div>
          <div class="modal-actions"><button class="btn btn-ghost" onclick="closeModals()">Cancel</button><button class="btn btn-primary" id="i-create">Add staff member</button></div>
        </div>

      
      </main>
@endsection

@push('scripts')
<script>window.STAFF_LIST = {{ Illuminate\Support\Js::from($staffList) }};</script>
@verbatim
<script>

    initAdminPage("roles", "Staff & roles");
    if (AdminCore.blocked("roles")) throw new Error("no access");
    const $ = (id) => document.getElementById(id);
    const me = AdminAuth.me();
    $("invite-btn").innerHTML = ICONS.plus + "<span>Add staff</span>"; $("inv-close").innerHTML = ICONS.x;
    const sheikhName = (id) => (ARTISTS.find((a) => a.id === id) || {}).name || "—";
    const supers = () => AdminAuth.staff().filter((s) => s.role === "super_admin" && s.status === "Active");
    const roleBadge = (r) => `<span class="badge ${ROLES[r].badge}">${esc(ROLES[r].label)}</span>`;
    const roleOpts = Object.entries(ROLES).map(([v, o]) => ({ v, l: o.label }));
    const sheikhOpts = () => Admin.collection("artist").filter((a) => !a._del).map((a) => ({ v: a.id, l: a.name }));

    const table = new DataTable({
      el: $("table"), id: "staff", exportName: "staff", select: false,
      rows: () => AdminAuth.staff(), getId: (r) => r.id,
      search: (r) => `${r.name} ${r.email} ${ROLES[r.role].label}`, searchPlaceholder: "Search staff…", defaultSort: { key: "name", dir: "asc" },
      filters: [{ key: "role", label: "Role", all: "All roles", options: roleOpts, test: (r, v) => r.role === v }, { key: "status", label: "Status", all: "Any status", options: ["Active", "Disabled"], test: (r, v) => r.status === v }],
      columns: [
        { key: "name", label: "Person", sort: (r) => r.name, render: (r) => `<div class="dt-cell-main"><img src="${AVATAR(r.name, 100)}" alt="" style="border-radius:50%;" /><div style="min-width:0;"><span class="t">${esc(r.name)}${r.id === me.id ? ' <span class="badge badge-accent">You</span>' : ""}</span><span class="s">${esc(r.email)}</span></div></div>` },
        { key: "role", label: "Role", sort: (r) => ROLES[r.role].label, csv: (r) => ROLES[r.role].label, render: (r) => roleBadge(r.role) },
        { key: "scope", label: "Sees", sort: (r) => (r.role === "sheikh" ? sheikhName(r.sheikhId) : "Everything"), render: (r) => (r.role === "sheikh" ? `Only ${esc(sheikhName(r.sheikhId))}'s content` : r.role === "moderator" ? "Comments, reports, users" : r.role === "editor" ? "All content" : "Everything") },
        { key: "created", label: "Added", sort: (r) => r.created || "", csv: (r) => r.created, render: (r) => `<span class="text-secondary">${esc(r.created ? AdminFmt.when(r.created).split(",").slice(0, 2).join(",") : "")}</span>` },
        { key: "status", label: "Status", sort: (r) => r.status, render: (r) => `<span class="badge ${r.status === "Active" ? "badge-success" : "badge-neutral"}">${esc(r.status)}</span>` },
      ],
      actions: [
        { id: "edit", icon: "edit", title: "Edit", run: (r, t) => t.openAt(t._rows.findIndex((x) => x.id === r.id)) },
        { id: "del", icon: "trash", title: "Remove", danger: true, show: (r) => r.id !== me.id, run: (r) => remove(r) },
      ],
      onOpen: (r, ctx) => openPanel(r, ctx),
    });

    async function remove(r) {
      if (r.role === "super_admin" && supers().length <= 1) return toast("There must be at least one active super admin", "warning");
      if (!(await Confirm.ask({ title: `Remove ${r.name}?`, body: `They lose access to the admin straight away. Content they created stays.`, confirmText: "Remove access", tone: "danger" }))) return;
      const res = await AdminApi("DELETE", `staff/${r.id}`);
      if (!res.ok) return toast(firstError(res), "warning");
      const list = AdminAuth.staff(); list.splice(list.findIndex((x) => x.id === r.id), 1);
      toast("Staff member removed", "warning"); table.refresh();
      return true;
    }
    function firstError(res) { return Object.values(res.data.errors || {})[0]?.[0] || res.data.message || "That didn't work. Please try again."; }
    async function resetPassword(r) {
      if (!(await Confirm.ask({ title: `Reset ${r.name}'s password?`, body: "They are signed out and get a temporary password, which you pass on to them.", confirmText: "Reset password", tone: "primary" }))) return;
      const res = await AdminApi("POST", `staff/${r.id}/password`);
      if (!res.ok) return toast(firstError(res), "warning");
      showTemporaryPassword(r.name, r.email, res.data.password);
    }
    function openPanel(r, ctx) {
      const self = r.id === me.id;
      Panel.open({
        title: r.name, subtitle: r.email, img: AVATAR(r.name, 100), badges: roleBadge(r.role) + `<span class="badge ${r.status === "Active" ? "badge-success" : "badge-neutral"}">${esc(r.status)}</span>`,
        nav: { index: ctx.index, count: ctx.count, go: ctx.go },
        deleteText: "Remove access", onDelete: self ? null : async () => { if (await remove(r)) Panel.close(true); },
        actions: self ? [] : [{ label: "Reset password", icon: "lock", run: () => resetPassword(r) }],
        intro: `<div class="hint-box">${ICONS.lock}<div>${esc(ROLES[r.role].desc)}</div></div>`,
        values: { name: r.name, email: r.email, role: r.role, sheikhId: r.sheikhId || "", status: r.status },
        sections: [{ title: "Account", fields: [
          { key: "name", label: "Name", required: true }, { key: "email", label: "Email", type: "email", required: true },
          { key: "role", label: "Role", type: "select", options: roleOpts, readOnly: self, hint: self ? "You can't change your own role." : "" },
          { key: "sheikhId", label: "Sheikh (for Sheikh accounts)", type: "select", options: [{ v: "", l: "—" }, ...sheikhOpts()] },
          { key: "status", label: "Status", type: "select", options: ["Active", "Disabled"], readOnly: self },
        ] }],
        validate: (v) => {
          const e = {};
          if (!/^\S+@\S+\.\S+$/.test(v.email)) e.email = "Enter a valid email.";
          if (AdminAuth.staff().some((s) => s.id !== r.id && s.email.toLowerCase() === v.email.toLowerCase())) e.email = "Another staff member already uses this email.";
          if (v.role === "sheikh" && !v.sheikhId) e.sheikhId = "Choose which sheikh this account is for.";
          if (r.role === "super_admin" && (v.role !== "super_admin" || v.status !== "Active") && supers().length <= 1) e.role = "There must be at least one active super admin.";
          return e;
        },
        onSave: async (v) => {
          if (v.role !== r.role && !(await Confirm.ask({ title: "Change this role?", body: `${esc(r.name)} will go from <strong>${esc(ROLES[r.role].label)}</strong> to <strong>${esc(ROLES[v.role].label)}</strong> and see a different admin next time the page loads.`, confirmText: "Change role", tone: "primary" }))) return false;
          const res = await AdminApi("PUT", `staff/${r.id}`, { name: v.name.trim(), email: v.email.trim(), role: v.role, status: v.status, sheikh_ref: v.role === "sheikh" ? v.sheikhId : null });
          if (!res.ok) { toast(firstError(res), "warning"); return false; }
          Object.assign(r, res.data.staff);
          toast("Saved", "success"); table.refresh(); ctx.go(table._rows.findIndex((x) => x.id === r.id));
        },
      });
    }

    /* invite */
    $("i-role").innerHTML = roleOpts.map((o) => `<option value="${o.v}">${esc(o.l)}</option>`).join("");
    $("i-role").value = "editor"; $("i-sheikh").innerHTML = `<option value="">Choose…</option>` + sheikhOpts().map((o) => `<option value="${o.v}">${esc(o.l)}</option>`).join("");
    const roleChange = () => { $("i-role-desc").textContent = ROLES[$("i-role").value].desc; $("i-sheikh-wrap").hidden = $("i-role").value !== "sheikh"; };
    $("i-role").addEventListener("change", roleChange); roleChange();
    $("invite-btn").addEventListener("click", () => { ensureOverlay(); openModal("invite-modal"); setTimeout(() => $("i-name").focus(), 80); });
    $("i-create").addEventListener("click", async () => {
      ["e-name", "e-email", "e-sheikh"].forEach((x) => { $(x).textContent = ""; });
      const name = $("i-name").value.trim(), email = $("i-email").value.trim(), role = $("i-role").value, sh = $("i-sheikh").value;
      if (name.length < 3) { $("e-name").textContent = "Enter their full name."; return $("i-name").focus(); }
      if (!/^\S+@\S+\.\S+$/.test(email)) { $("e-email").textContent = "Enter a valid email address."; return $("i-email").focus(); }
      if (AdminAuth.staff().some((s) => s.email.toLowerCase() === email.toLowerCase())) { $("e-email").textContent = "That email already has an account."; return $("i-email").focus(); }
      if (role === "sheikh" && !sh) { $("e-sheikh").textContent = "Choose the sheikh."; return $("i-sheikh").focus(); }
      const res = await AdminApi("POST", "staff", { name, email, role, sheikh_ref: role === "sheikh" ? sh : null });
      if (!res.ok) {
        const e = res.data.errors || {};
        if (!e.name && !e.email && !e.sheikh_ref) return toast(firstError(res), "warning");
        $("e-name").textContent = e.name?.[0] || ""; $("e-email").textContent = e.email?.[0] || ""; $("e-sheikh").textContent = e.sheikh_ref?.[0] || "";
        return;
      }
      AdminAuth.staff().push(res.data.staff);
      closeModals(); ["i-name", "i-email"].forEach((x) => { $(x).value = ""; }); table.refresh();
      showTemporaryPassword(name, res.data.staff.email, res.data.password);
    });

    /* permission matrix */
    const ALL = ["super_admin", "editor", "moderator", "sheikh"];
    const MATRIX = [
      ["See the dashboard and statistics", { super_admin: 1, editor: 1, moderator: 1, sheikh: "own" }],
      ["Create and edit lectures, series and books", { super_admin: 1, editor: 1, sheikh: "own" }],
      ["Publish and unpublish", { super_admin: 1, editor: 1, sheikh: "own" }],
      ["Delete content (moves it to the trash)", { super_admin: 1, editor: 1 }],
      ["Feature content, manage topics and collections", { super_admin: 1, editor: 1 }],
      ["Restore items from the trash", { super_admin: 1, editor: 1 }],
      ["Review comments and listener reports", { super_admin: 1, moderator: 1 }],
      ["Warn and suspend listeners", { super_admin: 1, moderator: 1 }],
      ["View reports and export analytics", { super_admin: 1, editor: 1, sheikh: "own" }],
      ["Delete users, empty the trash for good", { super_admin: 1 }],
      ["Audit log, settings, staff and roles", { super_admin: 1 }],
    ];
    $("matrix").innerHTML = `<thead><tr><th>Permission</th>${ALL.map((r) => `<th style="text-align:center;">${esc(ROLES[r].label)}</th>`).join("")}</tr></thead><tbody>${MATRIX.map(([l, m]) => `<tr><td>${esc(l)}</td>${ALL.map((r) => `<td data-label="${esc(ROLES[r].label)}" style="text-align:center;">${m[r] === "own" ? '<span class="badge badge-neutral">Own only</span>' : m[r] ? `<span class="mx-ck">${ICONS.check}</span>` : '<span class="text-tertiary">—</span>'}</td>`).join("")}</tr>`).join("")}</tbody>`;
    labelTables();

  </script>
@endverbatim
@endpush
