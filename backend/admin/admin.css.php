<?php
/**
 * backend/admin/admin.css.php — wird per <link> als Stylesheet eingebunden.
 * (PHP-Endung, damit Hoster die Datei sicher ausliefern; wird als text/css gesendet.)
 */
header('Content-Type: text/css; charset=utf-8');
header('X-Content-Type-Options: nosniff');
?>
:root {
  --bg: #f5f4f0;
  --card: #ffffff;
  --ink: #1e2227;
  --muted: #6c737b;
  --border: #e2e0d8;
  --accent: #1652d8;
  --accent-d: #1140ad;
  --green: #1d8f4e;
  --amber: #c8820e;
  --red: #8f1d1d;
  --radius: 6px;
  --font: system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
  --serif: Georgia, Cambria, "Times New Roman", serif;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
  font-family: var(--font);
  background: var(--bg);
  color: var(--ink);
  line-height: 1.55;
  font-size: 15px;
}
a { color: var(--accent); text-decoration: none; }
a:hover { text-decoration: underline; }
.wrap { max-width: 1100px; margin: 0 auto; padding: 0 20px; }

/* Header */
.top {
  background: var(--ink);
  color: #fff;
  padding: 14px 0;
  position: sticky;
  top: 0;
  z-index: 10;
}
.top-inner { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.top-brand { font-family: var(--serif); font-size: 1.1rem; font-weight: 700; letter-spacing: .02em; color: #fff; }
.top-brand span { display: block; font-family: var(--font); font-size: .72rem; letter-spacing: .12em; text-transform: uppercase; color: #a6b0bc; font-weight: 600; }
.top nav { display: flex; align-items: center; gap: 18px; font-size: .875rem; }
.top nav a { color: #d2d6dc; }
.top nav a:hover { color: #fff; }

/* Layout */
main { padding: 28px 0 60px; }
.page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 22px; }
.page-head h1 { font-family: var(--serif); font-size: 1.75rem; font-weight: 600; line-height: 1.2; }
.page-head p { color: var(--muted); font-size: .9rem; margin-top: 4px; }

/* Karten */
.card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 22px; }
.card + .card { margin-top: 18px; }
.card h2 { font-family: var(--serif); font-size: 1.15rem; font-weight: 600; margin-bottom: 14px; }

/* Statistik */
.stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 22px; }
.stat { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 16px 18px; }
.stat .num { font-family: var(--serif); font-size: 2rem; font-weight: 600; line-height: 1; }
.stat .lbl { font-size: .78rem; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; font-weight: 600; margin-top: 6px; }
.stat.is-neu .num { color: var(--accent); }
.stat.is-bearbeitung .num { color: var(--amber); }
.stat.is-erledigt .num { color: var(--green); }

/* Filter */
.filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
.filters a {
  padding: 7px 14px; border: 1px solid var(--border); border-radius: 999px;
  font-size: .84rem; font-weight: 600; color: var(--ink); background: #fff;
}
.filters a:hover { text-decoration: none; border-color: var(--ink); }
.filters a.is-active { background: var(--accent); border-color: var(--accent); color: #fff; }

/* Tabelle */
.table-wrap { overflow-x: auto; background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); }
table { width: 100%; border-collapse: collapse; font-size: .875rem; }
thead th {
  text-align: left; padding: 12px 14px; font-size: .72rem; text-transform: uppercase;
  letter-spacing: .06em; color: var(--muted); border-bottom: 1px solid var(--border); white-space: nowrap;
}
tbody td { padding: 12px 14px; border-bottom: 1px solid var(--border); vertical-align: top; }
tbody tr:last-child td { border-bottom: none; }
tbody tr:hover { background: #faf9f6; }
.ref { font-family: ui-monospace, "SFMono-Regular", Consolas, monospace; font-weight: 600; white-space: nowrap; }
.nowrap { white-space: nowrap; }

/* Status-Badges */
.badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
.badge.neu { background: rgba(22,82,216,.1); color: var(--accent); }
.badge.in_bearbeitung { background: rgba(200,130,14,.14); color: var(--amber); }
.badge.erledigt { background: rgba(29,143,78,.12); color: var(--green); }
.badge.abgelehnt { background: rgba(143,29,29,.1); color: var(--red); }
.mail-flag { font-size: .72rem; color: var(--muted); }

/* Formulare / Buttons */
label { display: block; font-size: .84rem; font-weight: 600; margin-bottom: 5px; }
input[type=text], input[type=password], select {
  width: 100%; padding: 10px 12px; border: 1px solid #c9c6bc; border-radius: 4px;
  background: #fff; font-size: .95rem; font-family: inherit;
}
input:focus, select:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 2px rgba(22,82,216,.12); }
.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 6px;
  padding: 10px 18px; border: 1px solid transparent; border-radius: 4px;
  font-size: .9rem; font-weight: 600; cursor: pointer; font-family: inherit; background: #eee;
}
.btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
.btn-primary:hover { background: var(--accent-d); border-color: var(--accent-d); }
.btn-outline { background: #fff; border-color: #c9c6bc; color: var(--ink); }
.btn-outline:hover { border-color: var(--ink); }
.btn-sm { padding: 6px 12px; font-size: .82rem; }
.btn-block { width: 100%; }

/* Login */
.login-shell { max-width: 400px; margin: 60px auto; }
.login-shell h1 { font-family: var(--serif); font-size: 1.5rem; text-align: center; margin-bottom: 6px; }
.login-shell p.sub { text-align: center; color: var(--muted); margin-bottom: 24px; font-size: .9rem; }

/* Banner */
.alert { padding: 11px 14px; border-radius: 4px; font-size: .875rem; margin-bottom: 16px; }
.alert-error { background: #fdf2f2; border: 1px solid #e8b4b4; color: var(--red); }
.alert-ok { background: #eef7f1; border: 1px solid #b8ddc6; color: var(--green); }

/* Detail */
.detail-grid { display: grid; grid-template-columns: 1.4fr .6fr; gap: 18px; align-items: start; }
.kv { display: grid; grid-template-columns: 140px 1fr; gap: 8px 16px; font-size: .9rem; }
.kv dt { color: var(--muted); font-weight: 600; }
.kv dd { margin: 0; }
.message-box { background: var(--bg); border: 1px solid var(--border); border-radius: 4px; padding: 12px 14px; white-space: pre-wrap; font-size: .9rem; }
.actions { display: flex; flex-wrap: wrap; gap: 8px; }
hr.sep { border: none; border-top: 1px solid var(--border); margin: 18px 0; }
.muted { color: var(--muted); }
.empty { text-align: center; padding: 40px; color: var(--muted); }

@media (max-width: 760px) {
  .stats { grid-template-columns: repeat(2, 1fr); }
  .detail-grid { grid-template-columns: 1fr; }
  .kv { grid-template-columns: 1fr; gap: 2px 0; }
  .kv dd { margin-bottom: 8px; }
}
