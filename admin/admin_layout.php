<?php
// admin/admin_layout.php
// Incluir después de requireAdmin()
// $adminPage debe estar definida: 'dashboard'|'users'|'labs'
if (!isset($adminPage)) $adminPage = '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>AG LABS · Admin — <?= htmlspecialchars($pageTitle ?? 'Panel') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&family=Bebas+Neue&family=Orbitron:wght@400;700;900&display=swap" rel="stylesheet"/>
<style>
:root{
  --bg:#080b10;--surface:#0d1117;--border:#1a2332;
  --green:#00ff9f;--cyan:#00cfff;--red:#ff2d5a;
  --yellow:#ffcc00;--pesadilla:#a020f0;
  --dim:#3a4a5c;--text:#c8d8e8;--admin:#ff6b35;
  --mono:'Share Tech Mono',monospace;
  --display:'Orbitron',sans-serif;
  --title:'Bebas Neue',sans-serif;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
html{scroll-behavior:smooth;}
body{background:var(--bg);color:var(--text);font-family:var(--mono);min-height:100vh;display:flex;flex-direction:column;}
body::before{content:'';position:fixed;inset:0;background-image:linear-gradient(rgba(255,107,53,.02) 1px,transparent 1px),linear-gradient(90deg,rgba(255,107,53,.02) 1px,transparent 1px);background-size:40px 40px;pointer-events:none;}

/* ── TOP BAR ── */
.admin-topbar{
  background:rgba(13,17,23,.97);
  border-bottom:2px solid var(--admin);
  display:flex;align-items:center;
  padding:0 24px;height:56px;gap:16px;
  position:sticky;top:0;z-index:200;
  backdrop-filter:blur(12px);
}
.admin-logo{
  font-family:var(--title);font-size:22px;letter-spacing:2px;
  text-decoration:none;display:flex;align-items:center;gap:10px;
  color:#fff;margin-right:auto;
}
.admin-logo em{
  font-style:normal;font-size:9px;
  background:var(--admin);color:#080b10;
  padding:2px 8px;letter-spacing:3px;font-family:var(--display);
  vertical-align:middle;
}
.admin-nav{display:flex;gap:4px;}
.admin-link{
  font-family:var(--display);font-size:9px;letter-spacing:2px;
  text-transform:uppercase;text-decoration:none;
  padding:6px 14px;color:var(--dim);
  border:1px solid transparent;transition:all .2s;
}
.admin-link:hover{color:var(--text);border-color:var(--border);background:rgba(255,255,255,.03);}
.admin-link.active{color:var(--admin);border-color:rgba(255,107,53,.4);background:rgba(255,107,53,.06);}
.admin-user{
  font-size:10px;color:var(--dim);
  display:flex;align-items:center;gap:8px;
}
.admin-user a{color:var(--dim);text-decoration:none;font-size:9px;letter-spacing:1px;}
.admin-user a:hover{color:var(--red);}

/* ── EXPORT DROPDOWN ── */
.admin-export-dropdown{
  display:none;position:absolute;top:calc(100% + 6px);right:0;
  background:var(--surface);border:1px solid rgba(255,107,53,.4);
  min-width:210px;z-index:300;
  box-shadow:0 8px 24px rgba(0,0,0,.6);
}
.admin-export-menu.open .admin-export-dropdown{display:block;}
.admin-export-dropdown a{
  display:block;padding:10px 16px;font-family:var(--mono);
  font-size:10px;color:var(--dim);text-decoration:none;
  border-bottom:1px solid var(--border);letter-spacing:1px;
  transition:all .15s;
}
.admin-export-dropdown a:last-child{border-bottom:none;}
.admin-export-dropdown a:hover{color:var(--admin);background:rgba(255,107,53,.06);padding-left:22px;}

/* ── LAYOUT ── */
.admin-wrap{max-width:1300px;margin:0 auto;padding:36px 24px 80px;flex:1;}

/* ── STATS CARDS ── */
.stats-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;margin-bottom:32px;}
.stat-card{
  border:1px solid var(--border);background:var(--surface);
  padding:20px;position:relative;overflow:hidden;
}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:var(--sc,var(--admin));}
.stat-val{font-family:var(--title);font-size:clamp(32px,5vw,48px);line-height:1;color:var(--sc,var(--admin));margin-bottom:4px;}
.stat-lbl{font-size:9px;color:var(--dim);letter-spacing:2px;text-transform:uppercase;}
.stat-sub{font-size:10px;color:var(--dim);margin-top:6px;}
.stat-sub span{color:var(--sc,var(--admin));}

/* ── SECTION HEADER ── */
.section-hd{
  display:flex;align-items:center;justify-content:space-between;
  margin-bottom:16px;gap:12px;flex-wrap:wrap;
}
.section-hd h2{font-family:var(--display);font-size:11px;letter-spacing:4px;color:var(--dim);text-transform:uppercase;}
.btn-admin{
  font-family:var(--display);font-size:9px;letter-spacing:2px;
  text-transform:uppercase;padding:8px 18px;border:none;cursor:pointer;
  transition:all .2s;text-decoration:none;display:inline-flex;align-items:center;gap:6px;
}
.btn-green {background:var(--green);color:#080b10;}
.btn-green:hover{background:#fff;}
.btn-red   {background:var(--red);color:#fff;}
.btn-red:hover{background:#fff;color:var(--red);}
.btn-cyan  {background:var(--cyan);color:#080b10;}
.btn-cyan:hover{background:#fff;}
.btn-dim   {background:transparent;color:var(--dim);border:1px solid var(--border);}
.btn-dim:hover{color:var(--text);border-color:var(--text);}

/* ── TABLE ── */
.admin-table-wrap{border:1px solid var(--border);overflow-x:auto;margin-bottom:28px;-webkit-overflow-scrolling:touch;}
table{width:100%;border-collapse:collapse;min-width:600px;}
thead tr{background:rgba(255,107,53,.04);border-bottom:1px solid var(--border);}
th{font-family:var(--display);font-size:9px;letter-spacing:2px;color:var(--dim);padding:12px 16px;text-align:left;text-transform:uppercase;white-space:nowrap;}
tbody tr{border-bottom:1px solid var(--border);transition:background .15s;}
tbody tr:hover{background:rgba(255,107,53,.03);}
tbody tr:last-child{border-bottom:none;}
td{padding:12px 16px;font-size:12px;vertical-align:middle;}

/* ── BADGES ── */
.badge{font-size:8px;padding:2px 8px;letter-spacing:1px;border:1px solid;text-transform:uppercase;white-space:nowrap;}
.badge-green{color:var(--green);border-color:rgba(0,255,159,.3);}
.badge-red  {color:var(--red);border-color:rgba(255,45,90,.3);}
.badge-dim  {color:var(--dim);border-color:var(--border);}
.badge-admin{color:var(--admin);border-color:rgba(255,107,53,.3);}

/* ── FORM ── */
.admin-form{border:1px solid var(--border);background:var(--surface);padding:28px;}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;}
.form-full{grid-column:1/-1;}
.field{display:flex;flex-direction:column;gap:6px;}
.field label{font-size:9px;color:var(--dim);letter-spacing:2px;text-transform:uppercase;}
.field input,.field select,.field textarea{
  background:var(--bg);border:1px solid var(--border);
  color:var(--text);font-family:var(--mono);font-size:12px;
  padding:10px 13px;outline:none;transition:border-color .2s;width:100%;
}
.field textarea{resize:vertical;min-height:90px;}
.field input:focus,.field select:focus,.field textarea:focus{border-color:rgba(255,107,53,.5);}
.field select option{background:var(--bg);}

/* ── ALERTS ── */
.alert{font-size:11px;padding:10px 16px;margin-bottom:16px;border:1px solid;}
.alert-ok {color:var(--green);background:rgba(0,255,159,.07);border-color:rgba(0,255,159,.3);}
.alert-err{color:var(--red);background:rgba(255,45,90,.07);border-color:rgba(255,45,90,.3);}

/* ── SEARCH ── */
.search-bar{position:relative;max-width:300px;}
.search-bar input{width:100%;background:var(--surface);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:12px;padding:9px 12px 9px 32px;outline:none;}
.search-bar input:focus{border-color:rgba(255,107,53,.5);}
.search-bar::before{content:'⌕';position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--dim);font-size:14px;}

/* RESPONSIVE */
@media(max-width:768px){
  .form-grid{grid-template-columns:1fr;}
  .admin-nav{display:none;}
  .admin-wrap{padding:20px 12px 60px;}
}
</style>

<nav class="admin-topbar">
  <a class="admin-logo" href="index.php">
    AG LABS <em>ADMIN</em>
  </a>
  <div class="admin-nav">
    <a class="admin-link <?= $adminPage==='dashboard'?'active':'' ?>" href="index.php">📊 Dashboard</a>
    <a class="admin-link <?= $adminPage==='users'?'active':'' ?>" href="users.php">👤 Usuarios</a>
    <a class="admin-link <?= $adminPage==='labs'?'active':'' ?>" href="labs.php">⚡ Labs</a>
    <div class="admin-export-menu" style="position:relative">
      <button class="admin-link" style="background:none;border:none;cursor:pointer;color:var(--dim)" onclick="this.parentElement.classList.toggle('open')">📤 Exportar ▾</button>
      <div class="admin-export-dropdown">
        <a href="export_csv.php?type=stats">📊 Estadísticas generales</a>
        <a href="export_csv.php?type=users">👤 Usuarios completo</a>
        <a href="export_csv.php?type=ranking">🏆 Ranking</a>
        <a href="export_csv.php?type=labs">⚡ Labs</a>
        <a href="export_csv.php?type=solves">✅ Historial solves</a>
        <a href="export_csv.php?type=flags">🚩 Flag submissions</a>
        <a href="export_csv.php?type=academy">🎓 Progreso academy</a>
      </div>
    </div>
  </div>
  <div class="admin-user">
    <?= htmlspecialchars(adminUser()['avatar']) ?>
    <?= htmlspecialchars(adminUser()['username']) ?>
    <a href="../logout.php">Salir</a>
  </div>
</nav>
<div class="admin-wrap">
