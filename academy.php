<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
$page = 'academy';
requireLogin();

$pdo    = getDB();
$userId = currentUser()['id'];

// Módulos del Progreso de cda user
function getModulesWithProgress(PDO $pdo, string $branch, int $userId): array {
    $mods = $pdo->prepare("SELECT * FROM academy_modules WHERE branch=? AND is_active=1 ORDER BY position ASC");
    $mods->execute([$branch]);
    $mods = $mods->fetchAll();

    foreach ($mods as &$mod) {
        // Progreso en la teoría
        $tp = $pdo->prepare("SELECT completed, sections_done FROM academy_theory_progress WHERE user_id=? AND module_id=?");
        $tp->execute([$userId, $mod['id']]);
        $trow = $tp->fetch();
        $mod['theory_completed'] = $trow ? (bool)$trow['completed'] : false;
        $done = $trow ? count(json_decode($trow['sections_done'] ?? '[]', true)) : 0;

        $total = $pdo->prepare("SELECT COUNT(*) FROM academy_sections WHERE module_id=?");
        $total->execute([$mod['id']]);
        $totalSections = (int)$total->fetchColumn();
        $mod['theory_pct'] = $totalSections > 0 ? min(100, round($done / $totalSections * 100)) : 0;

        // Aprobado
        $ea = $pdo->prepare("SELECT passed FROM academy_exam_attempts WHERE user_id=? AND module_id=? AND passed=1 LIMIT 1");
        $ea->execute([$userId, $mod['id']]);
        $mod['exam_passed'] = (bool)$ea->fetch();
    }
    return $mods;
}

$offensiveMods = getModulesWithProgress($pdo, 'offensive', $userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" sizes="32x32" href="image/favicon_io/32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="image/favicon_io/16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="image/favicon_io/apple-touch-icon.png">
    <link rel="manifest" href="image/favicon_io/site.webmanifest">
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>ELITE HACK</title>
<link rel="stylesheet" href="style.css"/>
<style>
@keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
main{position:relative;z-index:1;}
.page-header{margin-bottom:40px;animation:fadeUp .6s ease both;}

.branches{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:48px;animation:fadeUp .7s ease both;}
.branch-card{
  border:1px solid var(--border);background:var(--surface);
  padding:32px 28px;position:relative;overflow:hidden;
  cursor:pointer;transition:all .25s;text-decoration:none;display:block;
}
.branch-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--accent);}
.branch-card:hover{transform:translateY(-4px);border-color:var(--accent);}
.branch-card.offensive{--accent:var(--red);}
.branch-card.defensive{--accent:var(--cyan);}
.branch-card.disabled{opacity:.5;cursor:not-allowed;pointer-events:none;}
.branch-icon{font-size:40px;margin-bottom:14px;display:block;}
.branch-title{font-family:var(--title);font-size:clamp(28px,4vw,42px);letter-spacing:2px;color:#fff;margin-bottom:8px;}
.branch-desc{font-size:11px;color:var(--dim);line-height:1.7;margin-bottom:16px;}
.branch-meta{display:flex;gap:16px;font-size:10px;color:var(--dim);flex-wrap:wrap;}
.branch-meta span{padding:3px 10px;border:1px solid var(--border);}
.branch-badge{position:absolute;top:16px;right:16px;font-size:9px;padding:3px 10px;letter-spacing:2px;text-transform:uppercase;border:1px solid;color:var(--accent);border-color:var(--accent);}
.soon{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(8,11,16,.7);font-family:var(--display);font-size:11px;letter-spacing:3px;color:var(--dim);}

.section-title{font-family:var(--display);font-size:11px;letter-spacing:4px;color:var(--dim);text-transform:uppercase;margin-bottom:20px;padding-bottom:10px;border-bottom:1px solid var(--border);}
.modules-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;}

.mod-card{
  border:1px solid var(--border);background:var(--surface);
  padding:22px;position:relative;overflow:hidden;
  text-decoration:none;display:block;transition:all .25s;
  animation:fadeUp .5s ease both;
}
.mod-card:hover{transform:translateY(-3px);border-color:rgba(255,45,90,.4);}
.mod-card::before{content:'';position:absolute;top:0;left:0;bottom:0;width:3px;background:var(--c,var(--dim));}

.mod-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;}
.mod-num{font-family:var(--title);font-size:36px;line-height:1;color:var(--border);}
.circle-wrap{position:relative;width:56px;height:56px;flex-shrink:0;}
.circle-bg{fill:none;stroke:var(--border);stroke-width:4;}
.circle-fg{fill:none;stroke-width:4;stroke-linecap:round;transform:rotate(-90deg);transform-origin:50% 50%;transition:stroke-dashoffset .6s ease;}
.circle-text{font-family:var(--display);font-size:9px;fill:var(--text);dominant-baseline:middle;text-anchor:middle;}

.mod-title{font-family:var(--display);font-size:12px;letter-spacing:1px;color:#fff;margin-bottom:6px;}
.mod-desc{font-size:10px;color:var(--dim);line-height:1.6;margin-bottom:14px;}
.mod-badges{display:flex;gap:6px;flex-wrap:wrap;}
.mbadge{font-size:8px;padding:2px 8px;letter-spacing:1px;border:1px solid;text-transform:uppercase;}
.mbadge.done{color:var(--green);border-color:rgba(0,255,159,.4);}
.mbadge.exam{color:var(--gold);border-color:rgba(255,215,0,.4);}
.mbadge.locked{color:var(--dim);border-color:var(--border);}

@media(max-width:640px){
  .branches{grid-template-columns:1fr;}
  .modules-grid{grid-template-columns:1fr;}
}

.lang-warning {
  display: flex; align-items: flex-start; gap: 16px;
  border: 1px solid rgba(160,32,240,.3);
  background: rgba(160,32,240,.05);
  padding: 18px 22px;
  margin-bottom: 32px;
  animation: fadeUp .65s ease both;
}
.lw-icon { font-size: 22px; flex-shrink: 0; margin-top: 2px; }
.lw-body { flex: 1; }
.lw-title {
  font-family: var(--display); font-size: 10px; letter-spacing: 3px;
  text-transform: uppercase; color: #a020f0; margin-bottom: 6px;
}
.lw-text { font-size: 11px; color: var(--dim); line-height: 1.8; }

</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="main-wrap">
  <div class="page-header">
    <div class="page-sub"><?= t('acad_sub') ?></div>
    <h1 class="page-title" style="background:linear-gradient(135deg,#fff,var(--red));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;"><?= t('acad_title') ?></h1>
  </div>


  <!-- Advertencia del lenguaje -->
  <div class="lang-warning">
    <div class="lw-icon">🌐</div>
    <div class="lw-body">
      <div class="lw-title"><?= t('acad_lang_notice') ?></div>
      <div class="lw-text"><?= t('acad_lang_warning') ?></div>
    </div>
  </div>

  <div class="branches">
    <a class="branch-card offensive" href="#offensive-modules">
      <span class="branch-icon">⚔️</span>
      <div class="branch-title">OFFENSIVE</div>
      <div class="branch-desc">Learn how attackers think. Pentesting, exploitation, web vulnerabilities, OSINT and more.</div>
      <div class="branch-meta">
        <span>7 <?= t('acad_modules') ?></span>
        <span><?= count(array_filter($offensiveMods, fn($m) => $m['theory_completed'])) ?> / 7 <?= t('acad_completed') ?></span>
      </div>
      <div class="branch-badge"><?= t('acad_available') ?></div>
    </a>
    <div class="branch-card defensive disabled">
      <span class="branch-icon">🛡️</span>
      <div class="branch-title">DEFENSIVE</div>
      <div class="branch-desc">Blue team skills: SIEM, incident response, threat hunting, hardening and forensics.</div>
      <div class="branch-meta"><span>7 <?= t('acad_modules') ?></span><span>Coming soon</span></div>
      <div class="soon"><?= t('acad_coming_soon') ?></div>
    </div>
  </div>

  <div id="offensive-modules">

    <!-- Introductorios -->
    <div class="section-title">⚔️ &nbsp;Offensive Security — Introductory</div>
    <div class="modules-grid">
      <?php foreach($offensiveMods as $i => $mod):
        $pct   = $mod['theory_pct'];
        $r     = 24; $circ = 2 * M_PI * $r;
        $dash  = $circ - ($circ * $pct / 100);
        $color = $pct >= 100 ? 'var(--green)' : ($pct > 0 ? 'var(--yellow)' : 'var(--dim)');
        $cardColor = $pct >= 100 ? 'var(--green)' : ($pct > 0 ? 'var(--yellow)' : 'var(--border)');
      ?>
      <a class="mod-card" href="academy_module.php?id=<?= $mod['id'] ?>"
         style="--c:<?= $cardColor ?>;animation-delay:<?= $i*.07 ?>s">
        <div class="mod-top">
          <div class="mod-num">0<?= $mod['position'] ?></div>
          <div class="circle-wrap">
            <svg width="56" height="56" viewBox="0 0 56 56">
              <circle class="circle-bg" cx="28" cy="28" r="<?= $r ?>"/>
              <circle class="circle-fg" cx="28" cy="28" r="<?= $r ?>"
                stroke="<?= $color ?>"
                stroke-dasharray="<?= $circ ?>"
                stroke-dashoffset="<?= $dash ?>"/>
              <text class="circle-text" x="28" y="28"><?= $pct ?>%</text>
            </svg>
          </div>
        </div>
        <div class="mod-title"><?= htmlspecialchars($mod['title']) ?></div>
        <div class="mod-desc"><?= htmlspecialchars($mod['description']) ?></div>
        <div class="mod-badges">
          <?php if($mod['theory_completed']): ?>
            <span class="mbadge done"><?= t('acad_theory_complete') ?></span>
          <?php else: ?>
            <span class="mbadge locked"><?= t('acad_theory') ?></span>
          <?php endif; ?>
          <?php if($mod['exam_passed']): ?>
            <span class="mbadge exam"><?= t('acad_exam_ok') ?></span>
          <?php elseif($mod['theory_completed']): ?>
            <span class="mbadge locked"><?= t('acad_exam_unlocked') ?></span>
          <?php else: ?>
            <span class="mbadge locked"><?= t('acad_exam_locked') ?></span>
          <?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Test Randoms -->
    <div style="margin-top:28px;text-align:center;animation:fadeUp .9s ease both;">
      <a href="academy_random.php?branch=offensive" style="display:inline-block;font-family:var(--display);font-size:11px;letter-spacing:3px;text-transform:uppercase;padding:13px 32px;background:transparent;color:var(--red);border:1px solid var(--red);text-decoration:none;transition:all .25s;clip-path:polygon(10px 0%,100% 0%,calc(100% - 10px) 100%,0% 100%);" onmouseover="this.style.background='var(--red)';this.style.color='#080b10'" onmouseout="this.style.background='transparent';this.style.color='var(--red)'">
        <?= t('acad_random_btn') ?> — Offensive
      </a>
      <div style="font-size:10px;color:var(--dim);margin-top:8px;letter-spacing:1px;"><?= t('acad_random_hint') ?></div>
    </div>

  </div>
</div>
</body>
</html>
