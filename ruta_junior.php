<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
$page = 'rutas';
requireLogin();

$pdo    = getDB();
$userId = currentUser()['id'];

// ── Módulos requeridos
$reqModSlugs = ['network-fundamentals','recon-osint','auth-access-control','pentesting-tools'];
$modules = [];
foreach ($reqModSlugs as $slug) {
    $m = $pdo->prepare("SELECT am.id, am.title, am.position, COALESCE(atp.completed,0) AS completed, COALESCE(atp.sections_done,'[]') AS sections_done FROM academy_modules am LEFT JOIN academy_theory_progress atp ON atp.module_id=am.id AND atp.user_id=? WHERE am.slug=?");
    $m->execute([$userId, $slug]);
    $row = $m->fetch();
    if ($row) {
        $total = (int)$pdo->prepare("SELECT COUNT(*) FROM academy_sections WHERE module_id=?")->execute([$row['id']]) ? 0 : 0;
        $ts = $pdo->prepare("SELECT COUNT(*) FROM academy_sections WHERE module_id=?");
        $ts->execute([$row['id']]);
        $totalSec = (int)$ts->fetchColumn();
        $doneSec  = count(json_decode($row['sections_done'], true));
        $row['pct'] = $totalSec > 0 ? round($doneSec / $totalSec * 100) : 0;
        $modules[] = $row;
    }
}

// ── Labs requeridos
$reqLabNames = [
    'Web Fuzzing','Anonymous','SSH Brute Force','Grafana LFI',
    'OpenFire RCE','SQL Injection Classic','Samba EternalBlue','Drupalgeddon2','WordPress Takeover'
];
$labs = [];
foreach ($reqLabNames as $name) {
    $ls = $pdo->prepare("SELECT c.id, c.name, c.difficulty, c.category, c.points, (SELECT COUNT(*) FROM solves WHERE user_id=? AND challenge_id=c.id) AS solved FROM challenges c WHERE c.name=? LIMIT 1");
    $ls->execute([$userId, $name]);
    $row = $ls->fetch();
    if ($row) $labs[] = $row;
}

$modsDone  = count(array_filter($modules, fn($m) => $m['completed']));
$labsDone  = count(array_filter($labs,    fn($l) => $l['solved']));
$totalItems = count($modules) + count($labs);
$doneItems  = $modsDone + $labsDone;
$pctTotal   = $totalItems > 0 ? round($doneItems / $totalItems * 100) : 0;

// Certificaciones objetivo
$certs = [
    [
        'name'    => 'eJPT',
        'full'    => 'eLearnSecurity Junior Penetration Tester',
        'issuer'  => 'INE Security',
        'level'   => 'Entry',
        'color'   => 'var(--green)',
        'icon'    => '🟢',
        'desc'    => 'The primary target of this path. A practical, hands-on exam that validates real-world penetration testing skills at entry level. Recognized globally in the industry.',
        'url'     => 'https://security.ine.com/certifications/ejpt-certification/',
    ],
    [
        'name'    => 'Security+',
        'full'    => 'CompTIA Security+',
        'issuer'  => 'CompTIA',
        'level'   => 'Entry',
        'color'   => '#ff8c00',
        'icon'    => '🟠',
        'desc'    => 'Foundational security certification. Recommended before or alongside eJPT. Covers a broad range of security concepts and is widely required in IT roles.',
        'url'     => 'https://www.comptia.org/certifications/security',
    ],
];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>ELITE HACK — Junior Pentester</title>
<link rel="stylesheet" href="style.css"/>
<style>
@keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
main{position:relative;z-index:1;}

/* Header */
.ruta-header{
  display:flex;align-items:flex-start;gap:24px;
  margin-bottom:36px;flex-wrap:wrap;
  animation:fadeUp .6s ease both;
}
.ruta-icon-big{font-size:64px;line-height:1;flex-shrink:0;}
.ruta-meta{flex:1;}
.back-link{font-size:10px;color:var(--dim);text-decoration:none;letter-spacing:2px;display:inline-flex;align-items:center;gap:6px;margin-bottom:10px;transition:color .2s;}
.back-link:hover{color:var(--green);}
.ruta-tag{font-size:9px;letter-spacing:3px;color:var(--green);text-transform:uppercase;margin-bottom:6px;}
.ruta-title{font-family:var(--title);font-size:clamp(36px,7vw,60px);line-height:1;letter-spacing:2px;color:#fff;margin-bottom:8px;}
.ruta-desc-text{font-size:12px;color:var(--dim);line-height:1.8;max-width:600px;}

/* Global progress */
.global-prog{
  border:1px solid var(--border);background:var(--surface);
  padding:24px 28px;margin-bottom:32px;
  animation:fadeUp .65s ease both;
  display:flex;align-items:center;gap:28px;flex-wrap:wrap;
}
.gp-circle{flex-shrink:0;}
.gp-info{flex:1;}
.gp-title{font-family:var(--display);font-size:11px;letter-spacing:3px;color:var(--dim);text-transform:uppercase;margin-bottom:6px;}
.gp-bar-wrap{background:var(--border);height:6px;border-radius:3px;overflow:hidden;margin-bottom:6px;}
.gp-bar-fill{height:6px;border-radius:3px;background:linear-gradient(90deg,var(--green),var(--cyan));transition:width .8s ease;}
.gp-nums{font-size:11px;color:var(--dim);}
.gp-nums span{color:var(--green);font-family:var(--display);}

/* Section header */
.sec-header{
  font-family:var(--display);font-size:10px;letter-spacing:4px;
  color:var(--dim);text-transform:uppercase;
  padding-bottom:10px;border-bottom:1px solid var(--border);
  margin-bottom:16px;margin-top:32px;
}

/* Modules list */
.mod-list{display:flex;flex-direction:column;gap:10px;margin-bottom:8px;}
.mod-item{
  border:1px solid var(--border);background:var(--surface);
  padding:16px 20px;display:flex;align-items:center;gap:16px;
  text-decoration:none;transition:all .2s;
}
.mod-item:hover{border-color:rgba(0,255,159,.4);background:rgba(0,255,159,.04);}
.mod-item.done{border-left:3px solid var(--green);}
.mod-item.pend{border-left:3px solid var(--border);}
.mi-num{font-family:var(--title);font-size:28px;color:var(--border);width:36px;flex-shrink:0;}
.mi-body{flex:1;}
.mi-title{font-family:var(--display);font-size:11px;letter-spacing:1px;color:#fff;margin-bottom:4px;}
.mi-bar-wrap{background:var(--border);height:2px;border-radius:1px;width:100%;margin-top:6px;}
.mi-bar-fill{height:2px;border-radius:1px;background:var(--green);}
.mi-status{font-size:9px;letter-spacing:2px;text-transform:uppercase;white-space:nowrap;flex-shrink:0;}
.mi-status.ok{color:var(--green);}
.mi-status.no{color:var(--dim);}
.mi-pct{font-size:10px;color:var(--dim);margin-top:2px;}

/* Labs grid */
.labs-grid{
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(240px,1fr));
  gap:10px;margin-bottom:8px;
}
.lab-item{
  border:1px solid var(--border);background:var(--surface);
  padding:14px 16px;display:flex;align-items:center;gap:12px;
  transition:all .2s;
}
.lab-item.done{border-left:3px solid var(--green);}
.lab-item.pend{border-left:3px solid var(--border);}
.lab-check{font-size:16px;flex-shrink:0;}
.lab-body{flex:1;min-width:0;}
.lab-name{font-size:11px;color:#fff;font-family:var(--display);letter-spacing:.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.lab-meta{font-size:9px;color:var(--dim);margin-top:3px;display:flex;gap:8px;}
.diff-dot{width:6px;height:6px;border-radius:50%;display:inline-block;margin-right:2px;vertical-align:middle;}
.diff-easy     {background:var(--green);}
.diff-medium   {background:var(--yellow);}
.diff-hard     {background:var(--red);}
.diff-pesadilla{background:var(--pesadilla,#a020f0);}

/* Certifications */
.certs-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;}
.cert-card{
  border:1px solid var(--border);background:var(--surface);
  padding:22px;position:relative;overflow:hidden;
  animation:fadeUp .7s ease both;
}
.cert-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:var(--cc);}
.cert-badge{
  display:inline-flex;align-items:center;gap:8px;
  margin-bottom:10px;
}
.cert-name{font-family:var(--title);font-size:28px;letter-spacing:1px;color:#fff;}
.cert-issuer{font-size:9px;color:var(--dim);letter-spacing:2px;text-transform:uppercase;margin-bottom:8px;}
.cert-full{font-size:11px;color:var(--text);margin-bottom:8px;font-style:italic;}
.cert-desc{font-size:11px;color:var(--dim);line-height:1.7;margin-bottom:12px;}
.cert-level{font-size:8px;padding:2px 8px;letter-spacing:2px;border:1px solid;text-transform:uppercase;}

@media(max-width:640px){
  .labs-grid{grid-template-columns:1fr;}
  .global-prog{flex-direction:column;align-items:stretch;}
}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="main-wrap">

  <!-- Header -->
  <div class="ruta-header">
    <div class="ruta-icon-big">🎯</div>
    <div class="ruta-meta">
      <a class="back-link" href="rutas.php"><?= t('rutas_back') ?></a>
      <div class="ruta-tag">// Learning Path</div>
      <div class="ruta-title"><?= t('rutas_jr_title') ?></div>
      <div class="ruta-desc-text"><?= t('rutas_jr_desc') ?></div>
    </div>
  </div>

  <!-- Progreso global -->
  <div class="global-prog">
    <div class="gp-circle">
      <?php $r=36; $circ=2*M_PI*$r; $dash=$circ-($circ*$pctTotal/100); ?>
      <svg width="88" height="88" viewBox="0 0 88 88">
        <circle cx="44" cy="44" r="<?=$r?>" fill="none" stroke="var(--border)" stroke-width="5"/>
        <circle cx="44" cy="44" r="<?=$r?>" fill="none" stroke="var(--green)" stroke-width="5"
          stroke-linecap="round" stroke-dasharray="<?=$circ?>" stroke-dashoffset="<?=$dash?>"
          transform="rotate(-90 44 44)"/>
        <text x="44" y="44" font-family="'Orbitron',sans-serif" font-size="13" fill="var(--green)"
          text-anchor="middle" dominant-baseline="middle"><?=$pctTotal?>%</text>
      </svg>
    </div>
    <div class="gp-info">
      <div class="gp-title"><?= t('rutas_progress') ?></div>
      <div class="gp-bar-wrap"><div class="gp-bar-fill" style="width:<?= $pctTotal ?>%"></div></div>
      <div class="gp-nums">
        <span><?= $doneItems ?></span> / <?= $totalItems ?> <?= t('rutas_complete') ?> —
        <?= t('rutas_req_mods') ?>: <span><?= $modsDone ?>/<?= count($modules) ?></span> ·
        <?= t('rutas_req_labs') ?>: <span><?= $labsDone ?>/<?= count($labs) ?></span>
      </div>
    </div>
  </div>

  <!-- Módulos requeridos -->
  <div class="sec-header">📚 <?= t('rutas_req_mods') ?></div>
  <div class="mod-list">
    <?php foreach($modules as $i => $m): $done = (bool)$m['completed']; ?>
      <a class="mod-item <?= $done?'done':'pend' ?>" href="academy_module.php?id=<?= $m['id'] ?>">
        <div class="mi-num">0<?= $m['position'] ?></div>
        <div class="mi-body">
          <div class="mi-title"><?= htmlspecialchars($m['title']) ?></div>
          <div class="mi-pct"><?= $m['pct'] ?>% <?= t('rutas_complete') ?></div>
          <div class="mi-bar-wrap"><div class="mi-bar-fill" style="width:<?= $m['pct'] ?>%"></div></div>
        </div>
        <div class="mi-status <?= $done?'ok':'no' ?>"><?= $done ? t('rutas_mod_done') : t('rutas_mod_pend') ?></div>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Labs requeridos -->
  <div class="sec-header">⚡ <?= t('rutas_req_labs') ?></div>
  <div class="labs-grid">
    <?php
    $diffColors = ['easy'=>'green','medium'=>'yellow','hard'=>'red','pesadilla'=>'pesadilla'];
    foreach($labs as $l): $done = (bool)$l['solved']; ?>
      <div class="lab-item <?= $done?'done':'pend' ?>">
        <div class="lab-check"><?= $done ? '✅' : '⬜' ?></div>
        <div class="lab-body">
          <div class="lab-name"><?= htmlspecialchars($l['name']) ?></div>
          <div class="lab-meta">
            <span>
              <span class="diff-dot diff-<?= $l['difficulty'] ?>"></span>
              <?= t('diff_' . $l['difficulty']) ?>
            </span>
            <span><?= strtoupper($l['category']) ?></span>
            <span><?= $l['points'] ?> pts</span>
          </div>
        </div>
        <div class="mi-status <?= $done?'ok':'no' ?>"><?= $done ? t('rutas_lab_done') : t('rutas_lab_pend') ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Certificaciones -->
  <div class="sec-header">🏅 <?= t('rutas_certs') ?></div>
  <p style="font-size:11px;color:var(--dim);line-height:1.8;margin-bottom:20px;"><?= t('rutas_certs_desc') ?></p>
  <div class="certs-grid">
    <?php foreach($certs as $i => $cert): ?>
      <div class="cert-card" style="--cc:<?= $cert['color'] ?>;animation-delay:<?= $i*.1 ?>s">
        <div class="cert-badge">
          <span style="font-size:22px"><?= $cert['icon'] ?></span>
          <span class="cert-name"><?= $cert['name'] ?></span>
        </div>
        <div class="cert-full"><?= $cert['full'] ?></div>
        <div class="cert-issuer"><?= $cert['issuer'] ?></div>
        <div class="cert-desc"><?= $cert['desc'] ?></div>
        <span class="cert-level" style="color:<?= $cert['color'] ?>;border-color:<?= $cert['color'] ?>">
          <?= $cert['level'] ?>
        </span>
      </div>
    <?php endforeach; ?>
  </div>

</div>
</body>
</html>
