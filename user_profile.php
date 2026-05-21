<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
$page = 'users';
requireLogin();

$pdo    = getDB();
$myId   = (int)currentUser()['id'];
$viewId = (int)($_GET['id'] ?? 0);

if (!$viewId || $viewId === $myId) {
    // Ver tu propio perfil → redirigir
    if ($viewId === $myId) { header('Location: profile.php'); exit; }
    header('Location: users_browse.php'); exit;
}

// Cargar usuario
$uStmt = $pdo->prepare("SELECT id, username, avatar, total_score, created_at FROM users WHERE id=?");
$uStmt->execute([$viewId]);
$profile = $uStmt->fetch();
if (!$profile) { header('Location: users_browse.php'); exit; }

// Estadísticas
$totalChallenges = (int)$pdo->query("SELECT COUNT(*) FROM challenges WHERE is_active=1")->fetchColumn();
$solved = $pdo->prepare("SELECT COUNT(*) FROM solves WHERE user_id=?");
$solved->execute([$viewId]);
$totalSolved = (int)$solved->fetchColumn();

// Posición ranking
$rankRows = $pdo->query("SELECT id, RANK() OVER (ORDER BY total_score DESC, created_at ASC) AS pos FROM users")->fetchAll();
$rankPos  = '—';
foreach ($rankRows as $r) {
    if ((int)$r['id'] === $viewId) { $rankPos = '#' . $r['pos']; break; }
}

// Labs resueltos
$solves = $pdo->prepare("
    SELECT c.name, c.difficulty, c.category, c.points, s.solved_at
    FROM solves s JOIN challenges c ON s.challenge_id=c.id
    WHERE s.user_id=? ORDER BY s.solved_at DESC
");
$solves->execute([$viewId]);
$solveList = $solves->fetchAll();

// Relación de amistad actual
$fStmt = $pdo->prepare("SELECT id, status, sender_id FROM friendships WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) LIMIT 1");
$fStmt->execute([$myId, $viewId, $viewId, $myId]);
$friendship = $fStmt->fetch();

$friendStatus = 'none'; // none | pending_sent | pending_received | accepted
if ($friendship) {
    if ($friendship['status'] === 'accepted') {
        $friendStatus = 'accepted';
    } elseif ($friendship['status'] === 'pending') {
        $friendStatus = ($friendship['sender_id'] == $myId) ? 'pending_sent' : 'pending_received';
    }
}

// Título/badge del perfil
$titleData = match(true) {
    $totalChallenges > 0 && $totalSolved >= $totalChallenges =>
        ['label'=>'[ GHOST IN THE MACHINE ]','color'=>'#ff2d5a','icon'=>'💀'],
    $totalSolved >= 2 =>
        ['label'=>'[ SCRIPT RUNNER ]','color'=>'#00cfff','icon'=>'🐇'],
    default =>
        ['label'=>'[ NOOB ]','color'=>'#3a4a5c','icon'=>'🥚'],
};

function diffColor2(string $d): string {
    return match($d) {
        'easy'=>'#00ff9f','medium'=>'#ffcc00','hard'=>'#ff2d5a','pesadilla'=>'#a020f0',default=>'#3a4a5c'
    };
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" <?= ($isRTL ?? false) ? 'dir="rtl"' : '' ?>>
<head>
    <link rel="icon" type="image/png" sizes="32x32" href="image/favicon_io/32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="image/favicon_io/16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="image/favicon_io/apple-touch-icon.png">
    <link rel="manifest" href="image/favicon_io/site.webmanifest">
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>ELITE HACK — <?= htmlspecialchars($profile['username']) ?></title>
<link rel="stylesheet" href="style.css"/>
<style>
@keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
main{position:relative;z-index:1;}

.profile-grid{display:grid;grid-template-columns:300px 1fr;gap:24px;align-items:start;}

/* Sidebar */
.profile-sidebar{display:flex;flex-direction:column;gap:16px;animation:fadeUp .6s ease both;}
.profile-card{border:1px solid var(--border);background:var(--surface);padding:28px;position:relative;overflow:hidden;}
.profile-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,var(--green),var(--cyan));}
.p-rank-title{font-family:var(--display);font-size:10px;letter-spacing:2px;text-align:center;margin-bottom:10px;padding:5px 8px;border:1px solid currentColor;}
.p-avatar{font-size:72px;text-align:center;margin-bottom:12px;filter:drop-shadow(0 0 20px rgba(0,255,159,.3));}
.p-name{font-family:var(--display);font-size:15px;letter-spacing:2px;color:#fff;text-align:center;margin-bottom:4px;}
.p-rank-desc{font-size:10px;color:var(--dim);text-align:center;font-style:italic;margin-bottom:20px;}

.stat-row{display:flex;justify-content:space-between;align-items:center;font-size:10px;padding:8px 0;border-bottom:1px solid var(--border);}
.stat-row:last-child{border-bottom:none;}
.stat-row .sk{color:var(--dim);letter-spacing:1px;text-transform:uppercase;}
.stat-row .sv{color:var(--green);font-family:var(--display);font-size:12px;}

/* Friend button */
.friend-btn{
  width:100%;margin-top:16px;font-family:var(--display);font-size:10px;
  letter-spacing:2px;padding:11px;border:none;cursor:pointer;
  text-transform:uppercase;transition:all .2s;
}
.fb-add     {background:var(--green);color:#080b10;}
.fb-add:hover{background:#fff;}
.fb-pending {background:transparent;color:var(--dim);border:1px solid var(--border);cursor:not-allowed;}
.fb-incoming{background:var(--cyan);color:#080b10;}
.fb-incoming:hover{background:#fff;}
.fb-friends {background:transparent;color:var(--green);border:1px solid rgba(0,255,159,.3);}
.fb-friends:hover{background:rgba(255,45,90,.1);color:var(--red);border-color:rgba(255,45,90,.3);}
.fb-msg{font-size:10px;text-align:center;padding:7px;margin-top:8px;display:none;}
.fb-msg.ok {color:var(--green);background:rgba(0,255,159,.07);border:1px solid rgba(0,255,159,.25);}
.fb-msg.err{color:var(--red);background:rgba(255,45,90,.07);border:1px solid rgba(255,45,90,.25);}

/* Incoming request actions */
.req-actions{display:flex;gap:8px;margin-top:12px;}
.req-actions button{flex:1;font-family:var(--display);font-size:9px;letter-spacing:2px;padding:9px;border:none;cursor:pointer;text-transform:uppercase;transition:all .2s;}
.btn-accept{background:var(--green);color:#080b10;}
.btn-accept:hover{background:#fff;}
.btn-reject{background:transparent;color:var(--dim);border:1px solid var(--border);}
.btn-reject:hover{color:var(--red);border-color:rgba(255,45,90,.4);}

/* Solves */
.section-hdr{font-family:var(--display);font-size:10px;letter-spacing:3px;color:var(--dim);text-transform:uppercase;padding-bottom:10px;border-bottom:1px solid var(--border);margin-bottom:14px;margin-top:28px;}
.section-hdr:first-of-type{margin-top:0;}
.solve-list{display:flex;flex-direction:column;gap:8px;}
.solve-item{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border:1px solid var(--border);background:var(--surface);gap:12px;}
.solve-name{color:#fff;font-size:12px;}
.solve-meta{display:flex;align-items:center;gap:10px;}
.diff-badge{font-size:8px;padding:2px 8px;letter-spacing:1px;border:1px solid;text-transform:uppercase;}
.solve-pts{color:var(--green);font-family:var(--display);font-size:13px;}
.solve-date{color:var(--dim);font-size:10px;white-space:nowrap;}
.empty-solves{text-align:center;padding:40px;color:var(--dim);font-size:11px;letter-spacing:2px;border:1px solid var(--border);}

@media(max-width:768px){
  .profile-grid{grid-template-columns:1fr;}
}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="main-wrap">

  <div style="margin-bottom:24px;animation:fadeUp .5s ease both">
    <a href="javascript:history.back()" style="font-size:10px;color:var(--dim);text-decoration:none;letter-spacing:2px;display:inline-flex;align-items:center;gap:6px;transition:color .2s"
       onmouseover="this.style.color='var(--green)'" onmouseout="this.style.color='var(--dim)'">← <?= t('rutas_back') ?></a>
  </div>

  <div class="profile-grid">

    <!-- SIDEBAR -->
    <div class="profile-sidebar">
      <div class="profile-card">
        <div class="p-rank-title" style="color:<?= $titleData['color'] ?>;border-color:<?= $titleData['color'] ?>">
          <?= $titleData['icon'] ?> <?= $titleData['label'] ?>
        </div>
        <div class="p-avatar"><?= htmlspecialchars($profile['avatar']) ?></div>
        <div class="p-name"><?= htmlspecialchars($profile['username']) ?></div>
        <div class="stat-row"><span class="sk"><?= t('social_stats') ?></span></div>
        <div class="stat-row">
          <span class="sk"><?= t('prof_stat_score') ?></span>
          <span class="sv"><?= number_format($profile['total_score']) ?> pts</span>
        </div>
        <div class="stat-row">
          <span class="sk"><?= t('social_labs_done') ?></span>
          <span class="sv"><?= $totalSolved ?> / <?= $totalChallenges ?></span>
        </div>
        <div class="stat-row">
          <span class="sk"><?= t('social_rank_pos') ?></span>
          <span class="sv"><?= $rankPos ?></span>
        </div>
        <div class="stat-row">
          <span class="sk"><?= t('social_member') ?></span>
          <span class="sv"><?= date('d/m/Y', strtotime($profile['created_at'])) ?></span>
        </div>

        <!-- Botón de amistad -->
        <?php if ($friendStatus === 'none'): ?>
          <button class="friend-btn fb-add" id="friend-btn" onclick="friendAction('send')">
            ➕ <?= t('social_add') ?>
          </button>

        <?php elseif ($friendStatus === 'pending_sent'): ?>
          <button class="friend-btn fb-pending" id="friend-btn" disabled>
            ⏳ <?= t('social_pending') ?>
          </button>

        <?php elseif ($friendStatus === 'pending_received'): ?>
          <div style="margin-top:12px;font-size:10px;color:var(--cyan);text-align:center;letter-spacing:1px;margin-bottom:6px">
            📩 Te ha enviado una solicitud
          </div>
          <div class="req-actions">
            <button class="btn-accept" onclick="friendAction('accept')">✓ <?= t('social_accept') ?></button>
            <button class="btn-reject" onclick="friendAction('reject')">✕ <?= t('social_reject') ?></button>
          </div>

        <?php elseif ($friendStatus === 'accepted'): ?>
          <button class="friend-btn fb-friends" id="friend-btn"
                  onclick="if(confirm('<?= t('social_remove') ?>?')) friendAction('remove')">
            ✓ <?= t('social_are_friends') ?>
          </button>
        <?php endif; ?>

        <div class="fb-msg" id="fb-msg"></div>
      </div>
    </div>

    <!-- MAIN: Labs resueltos -->
    <div style="animation:fadeUp .7s ease both">
      <div class="section-hdr">⚡ <?= t('social_labs_done') ?> (<?= $totalSolved ?>)</div>
      <?php if (empty($solveList)): ?>
        <div class="empty-solves"><?= t('social_no_solves') ?></div>
      <?php else: ?>
        <div class="solve-list">
          <?php foreach ($solveList as $s): ?>
            <div class="solve-item">
              <span class="solve-name"><?= htmlspecialchars($s['name']) ?></span>
              <div class="solve-meta">
                <span class="diff-badge" style="color:<?= diffColor2($s['difficulty']) ?>;border-color:<?= diffColor2($s['difficulty']) ?>40">
                  <?= htmlspecialchars($s['difficulty']) ?>
                </span>
                <span style="font-size:9px;color:var(--dim);text-transform:uppercase"><?= htmlspecialchars($s['category']) ?></span>
                <span class="solve-pts">+<?= $s['points'] ?></span>
                <span class="solve-date"><?= date('d/m/Y', strtotime($s['solved_at'])) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<script>
const TARGET_ID = <?= $viewId ?>;

async function friendAction(action) {
  const btn = document.getElementById('friend-btn');
  const msg = document.getElementById('fb-msg');
  const form = new FormData();
  form.append('action', action);
  form.append('uid', TARGET_ID);

  try {
    const r = await fetch('friends_ajax.php', { method: 'POST', body: form });
    const d = await r.json();
    msg.className = 'fb-msg ' + (d.ok ? 'ok' : 'err');
    msg.textContent = d.msg;
    msg.style.display = 'block';
    if (d.ok) setTimeout(() => location.reload(), 900);
  } catch(e) {
    msg.className = 'fb-msg err';
    msg.textContent = '<?= t('flag_error') ?>';
    msg.style.display = 'block';
  }
}
</script>

</body>
</html>
