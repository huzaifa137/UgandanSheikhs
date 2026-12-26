@extends('layouts.admin', ['active' => 'audit', 'heading' => 'Audit log'])

@section('title', 'Audit log — Ugandan Sheikhs Admin')

@section('content')
      <main class="admin-content">
        <div class="page-header">
          <div><h1 style="font-size:22px;">Audit log</h1><p>Sign-ins and staff account changes. Content changes are listed here once content is saved on the server.</p></div>
        </div>
        <div id="table"></div>

      
      </main>
@endsection

@push('scripts')
<script>window.AUDIT_LOG = {{ Illuminate\Support\Js::from($auditEntries) }};</script>
@verbatim
<script>

    initAdminPage("audit", "Audit log");
    if (AdminCore.blocked("audit")) throw new Error("no access");
    const $ = (id) => document.getElementById(id);
    const KINDS = { artist: "Sheikh", album: "Series", track: "Lecture", user: "User", comment: "Comment", book: "Book", staff: "Staff", settings: "Settings", moderation: "Moderation", session: "Session", trash: "Trash", export: "Export" };
    const table = new DataTable({
      el: $("table"), id: "audit", exportName: "audit-log", select: false, pageSize: 25,
      rows: () => Audit.list(),
      search: (r) => `${r.by} ${r.action} ${r.label} ${r.detail} ${KINDS[r.kind] || r.kind}`, searchPlaceholder: "Search the log…",
      defaultSort: { key: "at", dir: "desc" },
      emptyTitle: "Nothing logged yet", emptyBody: "Sign-ins and staff changes appear here.",
      filters: [
        { key: "who", label: "Who", all: "Everyone", options: () => [...new Set(Audit.list().map((a) => a.by))].sort(), test: (r, v) => r.by === v },
        { key: "kind", label: "Type", all: "All types", options: () => [...new Set(Audit.list().map((a) => a.kind).filter(Boolean))].map((k) => ({ v: k, l: KINDS[k] || k })), test: (r, v) => r.kind === v },
        { key: "action", label: "Action", all: "All actions", options: () => [...new Set(Audit.list().map((a) => a.action))].sort(), test: (r, v) => r.action === v },
        { key: "when", label: "When", all: "Any time", options: [{ v: "1", l: "Last 24 hours" }, { v: "7", l: "Last 7 days" }, { v: "30", l: "Last 30 days" }], test: (r, v) => Date.now() - new Date(r.at) < Number(v) * 86400000 },
      ],
      columns: [
        { key: "at", label: "When", sort: (r) => r.at, csv: (r) => r.at, render: (r) => `<span title="${esc(AdminFmt.when(r.at))}">${esc(AdminFmt.when(r.at))}</span><div class="text-tertiary" style="font-size:12px;">${esc(AdminFmt.ago(r.at))}</div>` },
        { key: "by", label: "Who", sort: (r) => r.by, render: (r) => `${esc(r.by)}${r.role && ROLES[r.role] ? `<div class="text-tertiary" style="font-size:12px;">${esc(ROLES[r.role].label)}</div>` : ""}` },
        { key: "action", label: "Action", sort: (r) => r.action, render: (r) => `<span class="badge ${/Deleted|Removed|Failed|Refused|Suspend|Rejected|forever|timed/i.test(r.action) ? "badge-error" : /Created|Added|Published|Restored|Approved/i.test(r.action) ? "badge-success" : "badge-neutral"}">${esc(r.action)}</span>` },
        { key: "kind", label: "Type", sort: (r) => KINDS[r.kind] || r.kind || "", csv: (r) => KINDS[r.kind] || r.kind, render: (r) => esc(KINDS[r.kind] || r.kind || "—") },
        { key: "label", label: "Item", sort: (r) => r.label, render: (r) => `<span class="truncate" style="display:block;max-width:280px;" title="${esc(r.label)}">${esc(r.label || "—")}</span>` },
        { key: "detail", label: "Details", sort: (r) => r.detail || "", render: (r) => `<span class="small muted" style="display:block;max-width:340px;white-space:normal;">${esc(r.detail || "")}</span>` },
      ],
    });

  </script>
@endverbatim
@endpush
