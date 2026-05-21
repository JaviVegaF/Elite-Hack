<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
$page = 'rutas';
requireLogin();

$userId = currentUser()['id'];
$pdo    = getDB();

// Progreso Junior Pentester
$reqModSlugs = ['network-fundamentals','recon-osint','auth-access-control','pentesting-tools'];
$reqLabNames = ['Web Fuzzing','FTP Anonymous','SSH Brute Force','Grafana LFI','OpenFire RCE','SQL Injection Classic','Samba EternalBlue','Drupalgeddon2','WordPress Takeover'];

$modsDone = 0;
foreach ($reqModSlugs as $slug) {
    $s = $pdo->prepare("SELECT completed FROM academy_theory_progress atp JOIN academy_modules am ON atp.module_id=am.id WHERE atp.user_id=? AND am.slug=? LIMIT 1");
    $s->execute([$userId, $slug]);
    if ($s->fetchColumn()) $modsDone++;
}

$labsDone = 0;
foreach ($reqLabNames as $name) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM solves s JOIN challenges c ON s.challenge_id=c.id WHERE s.user_id=? AND c.name=?");
    $s->execute([$userId, $name]);
    if ($s->fetchColumn()) $labsDone++;
}

$totalJr  = count($reqModSlugs) + count($reqLabNames);
$doneJr   = $modsDone + $labsDone;
$pctJr    = round($doneJr / $totalJr * 100);
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <link rel="icon" type="image/png" sizes="32x32" href="image/favicon_io/32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="image/favicon_io/16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="image/favicon_io/apple-touch-icon.png">
    <link rel="manifest" href="image/favicon_io/site.webmanifest">
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>ELITE HACK — <?= t('rutas_title') ?></title>
<link rel="stylesheet" href="style.css"/>
<style>
@keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
main{position:relative;z-index:1;}
.page-header{margin-bottom:40px;animation:fadeUp .6s ease both;}

.paths-grid{
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(300px,1fr));
  gap:20px;
}

.path-card{
  border:1px solid var(--border);
  background:var(--surface);
  padding:32px 28px;
  position:relative;overflow:hidden;
  transition:all .25s;
  text-decoration:none;display:block;
  animation:fadeUp .7s ease both;
}
.path-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--accent);}
.path-card.active-path:hover{transform:translateY(-5px);border-color:var(--accent);box-shadow:0 8px 32px rgba(0,0,0,.3);}
.path-card.disabled-path{opacity:.55;cursor:not-allowed;pointer-events:none;}

.path-card.jr    {--accent:var(--green);}
.path-card.web   {--accent:var(--cyan);}
.path-card.soc   {--accent:var(--yellow);}

.path-icon{font-size:44px;margin-bottom:16px;display:block;line-height:1;}
.path-title{font-family:var(--title);font-size:clamp(28px,5vw,40px);letter-spacing:2px;color:#fff;margin-bottom:8px;}
.path-desc{font-size:11px;color:var(--dim);line-height:1.8;margin-bottom:20px;}

.path-progress{margin-bottom:16px;}
.pp-label{display:flex;justify-content:space-between;font-size:10px;color:var(--dim);margin-bottom:5px;letter-spacing:1px;}
.pp-label span{color:var(--green);font-family:var(--display);}
.pp-bar{background:var(--border);height:3px;border-radius:2px;}
.pp-fill{height:3px;border-radius:2px;background:var(--green);transition:width .8s ease;}

.path-tags{display:flex;gap:6px;flex-wrap:wrap;}
.path-tag{font-size:8px;padding:3px 10px;letter-spacing:2px;border:1px solid var(--border);color:var(--dim);text-transform:uppercase;}
.path-tag.active-tag{color:var(--green);border-color:rgba(0,255,159,.3);}

.path-soon{
  position:absolute;inset:0;
  display:flex;align-items:center;justify-content:center;
  background:rgba(8,11,16,.75);backdrop-filter:blur(2px);
  font-family:var(--display);font-size:11px;letter-spacing:4px;
  color:var(--dim);text-transform:uppercase;
}

@media(max-width:640px){.paths-grid{grid-template-columns:1fr;}}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="main-wrap">
  <div class="page-header">
    <div class="page-sub"><?= t('rutas_sub') ?></div>
    <h1 class="page-title" style="background:linear-gradient(135deg,#fff,var(--green));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;"><?= t('rutas_title') ?></h1>
  </div>

  <div class="paths-grid">

    <!-- Junior Pentester -->
    <a class="path-card jr active-path" href="ruta_junior.php" style="animation-delay:0s">
      <span class="path-icon">🎯</span>
      <div class="path-title"><?= t('rutas_jr_title') ?></div>
      <div class="path-desc"><?= t('rutas_jr_desc') ?></div>
      <div class="path-progress">
        <div class="pp-label">
          <?= t('rutas_progress') ?>
          <span><?= $pctJr ?>%</span>
        </div>
        <div class="pp-bar"><div class="pp-fill" style="width:<?= $pctJr ?>%"></div></div>
      </div>
      <div class="path-tags">
        <div class="path-tag active-tag"><?= count($reqModSlugs) ?> <?= t('rutas_req_mods') ?></div>
        <div class="path-tag active-tag"><?= count($reqLabNames) ?> <?= t('rutas_req_labs') ?></div>
        <div class="path-tag active-tag">eJPT · PNPT · PenTest+</div>
      </div>
    </a>

    <!-- Web Pentester — COMING SOON -->
    <div class="path-card web disabled-path" style="animation-delay:.1s">
      <span class="path-icon">🌐</span>
      <div class="path-title"><?= t('rutas_web_title') ?></div>
      <div class="path-desc"><?= t('rutas_web_desc') ?></div>
      <div class="path-tags">
        <div class="path-tag">7 <?= t('rutas_req_mods') ?></div>
        <div class="path-tag">BSCP · eWPT</div>
      </div>
      <div class="path-soon"><?= t('rutas_coming') ?></div>
    </div>

    <!-- SOC Analyst — COMING SOON -->
    <div class="path-card soc disabled-path" style="animation-delay:.2s">
      <span class="path-icon">🛡️</span>
      <div class="path-title"><?= t('rutas_soc_title') ?></div>
      <div class="path-desc"><?= t('rutas_soc_desc') ?></div>
      <div class="path-tags">
        <div class="path-tag">7 <?= t('rutas_req_mods') ?></div>
        <div class="path-tag">CompTIA CySA+ · BTL1</div>
      </div>
      <div class="path-soon"><?= t('rutas_coming') ?></div>
    </div>

  </div>
</div>
</body>
</html>
