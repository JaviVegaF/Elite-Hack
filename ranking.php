<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
$page = 'ranking';

$pdo = getDB();
$users = $pdo->query("
    SELECT u.id, u.username, u.avatar, u.total_score, u.created_at,
           COUNT(s.id) AS challenges_solved
    FROM users u LEFT JOIN solves s ON s.user_id=u.id
    GROUP BY u.id ORDER BY u.total_score DESC, u.created_at ASC LIMIT 20
")->fetchAll();
$total_challenges = $pdo->query("SELECT COUNT(*) FROM challenges WHERE is_active=1")->fetchColumn();
$max_score = !empty($users) ? max(1, (int)$users[0]['total_score']) : 1;
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" <?= $isRTL ? 'dir="rtl"' : '' ?>>
<head>
    <link rel="icon" type="image/png" sizes="32x32" href="image/favicon_io/32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="image/favicon_io/16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="image/favicon_io/apple-touch-icon.png">
    <link rel="manifest" href="image/favicon_io/site.webmanifest">
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>ELITE HACK — <?= t('rank_title') ?></title>
<link rel="stylesheet" href="style.css"/>
<style>
@keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
main{position:relative;z-index:1;}
.page-header{margin-bottom:36px;animation:fadeUp .6s ease both;}
.podium{display:grid;grid-template-columns:1fr 1fr 1fr;grid-template-areas:"second first third";gap:12px;margin-bottom:36px;animation:fadeUp .7s ease both;}
.podium-card{border:1px solid var(--border);background:var(--surface);display:flex;flex-direction:column;align-items:center;padding:24px 10px;position:relative;overflow:hidden;transition:transform .25s;}
.podium-card:hover{transform:translateY(-4px);}
.podium-card::before{content:'';position:absolute;inset:0;background:var(--glow);opacity:.05;}
.p1{grid-area:first;--glow:var(--gold);border-color:rgba(255,215,0,.3);}
.p2{grid-area:second;--glow:var(--silver);border-color:rgba(192,200,212,.2);align-self:end;}
.p3{grid-area:third;--glow:var(--bronze);border-color:rgba(205,127,50,.2);align-self:end;}
.pm{font-family:var(--title);font-size:clamp(32px,6vw,56px);line-height:1;}
.p1 .pm{font-size:clamp(40px,8vw,70px);}
.pa{font-size:clamp(22px,4vw,34px);margin:6px 0;}
.pn{font-size:clamp(10px,2vw,13px);color:#fff;letter-spacing:1px;margin-bottom:4px;text-align:center;word-break:break-all;}
.ps{font-size:10px;color:var(--dim);}
.ps span{color:var(--green);font-size:clamp(14px,2.5vw,18px);}
.podium-empty{display:flex;align-items:center;justify-content:center;min-height:100px;color:var(--dim);font-size:11px;}
.table-wrap{border:1px solid var(--border);overflow-x:auto;animation:fadeUp .8s ease both;-webkit-overflow-scrolling:touch;}
table{width:100%;border-collapse:collapse;min-width:440px;}
thead tr{background:rgba(0,255,159,.04);border-bottom:1px solid var(--border);}
th{font-family:var(--display);font-size:9px;letter-spacing:3px;color:var(--dim);padding:13px 16px;text-align:left;text-transform:uppercase;white-space:nowrap;}
tbody tr{border-bottom:1px solid var(--border);transition:background .2s;}
tbody tr:hover{background:rgba(0,207,255,.04);}
tbody tr:last-child{border-bottom:none;}
td{padding:13px 16px;font-size:12px;vertical-align:middle;}
.td-pos{font-family:var(--title);font-size:22px;color:var(--dim);width:48px;}
.td-user{display:flex;align-items:center;gap:10px;}
.avatar{width:34px;height:34px;border-radius:50%;background:var(--border);display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;}
.uname{color:#fff;font-size:12px;word-break:break-all;}
.td-score{color:var(--green);font-size:14px;font-family:var(--display);white-space:nowrap;}
.td-solved{color:var(--dim);white-space:nowrap;}
.bar-wrap{width:70px;background:var(--border);height:3px;border-radius:2px;margin-top:4px;}
.bar-fill{height:3px;border-radius:2px;background:var(--green);}
.badge{font-size:8px;padding:2px 7px;letter-spacing:1px;border:1px solid rgba(0,207,255,.3);color:var(--cyan);text-transform:uppercase;}
.no-data{text-align:center;padding:60px;color:var(--dim);font-size:12px;letter-spacing:2px;}
@media(max-width:480px){.podium{gap:6px;}.podium-card{padding:14px 6px;}}
@media(max-width:360px){.podium{grid-template-columns:1fr;grid-template-areas:"first" "second" "third";}.p2,.p3{align-self:auto;}}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="main-wrap">
  <div class="page-header">
    <div class="page-sub"><?= t('rank_sub') ?></div>
    <h1 class="page-title"><?= t('rank_title') ?></h1>
  </div>

  <?php if(empty($users)): ?>
    <div class="no-data"><?= t('rank_empty') ?></div>
  <?php else:
    $medals  = ['🥇','🥈','🥉'];
    $classes = ['p1','p2','p3'];
    $order   = [1,0,2];
  ?>
  <div class="podium">
    <?php foreach($order as $i):
      if(!isset($users[$i])): ?>
        <div class="podium-card <?= $classes[$i] ?>"><div class="podium-empty">—</div></div>
      <?php else: $u=$users[$i]; ?>
        <div class="podium-card <?= $classes[$i] ?>">
          <div class="pm"><?= $medals[$i] ?></div>
          <div class="pa"><?= htmlspecialchars($u['avatar']) ?></div>
          <a class="pn" href="user_profile.php?id=<?= $u['id'] ?>" style="text-decoration:none;color:#fff;display:block;transition:color .2s" onmouseover="this.style.color='var(--green)'" onmouseout="this.style.color='#fff'"><?= htmlspecialchars($u['username']) ?></a>
          <div class="ps"><span><?= number_format($u['total_score']) ?></span> pts</div>
        </div>
    <?php endif; endforeach; ?>
  </div>

  <div class="table-wrap">
    <table>
      <thead><tr>
        <th><?= t('rank_th_pos') ?></th>
        <th><?= t('rank_th_user') ?></th>
        <th><?= t('rank_th_score') ?></th>
        <th><?= t('rank_th_challenges') ?></th>
        <th><?= t('rank_th_progress') ?></th>
      </tr></thead>
      <tbody>
      <?php foreach($users as $pos => $u):
        $pct   = round(($u['total_score'] / $max_score) * 100);
        $badge = match(true){ $pos===0 => 'ELITE', $u['total_score']>=500 => 'PRO', default => null };
      ?>
        <tr style="animation:fadeUp .5s ease <?= $pos*.06 ?>s both">
          <td class="td-pos"><?= $pos+1 ?></td>
          <td><div class="td-user">
            <div class="avatar"><?= htmlspecialchars($u['avatar']) ?></div>
            <div>
              <a class="uname" href="user_profile.php?id=<?= $u['id'] ?>" style="text-decoration:none;color:#fff;transition:color .2s" onmouseover="this.style.color='var(--green)'" onmouseout="this.style.color='#fff'"><?= htmlspecialchars($u['username']) ?></a>
              <?php if($badge): ?><span class="badge"><?= $badge ?></span><?php endif; ?>
            </div>
          </div></td>
          <td class="td-score"><?= number_format($u['total_score']) ?></td>
          <td class="td-solved"><?= $u['challenges_solved'] ?> / <?= $total_challenges ?></td>
          <td>
            <div style="font-size:9px;color:var(--dim);margin-bottom:3px"><?= $pct ?>%</div>
            <div class="bar-wrap"><div class="bar-fill" style="width:<?= $pct ?>%"></div></div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<script>
const hb=document.getElementById('hamburger'),nl=document.getElementById('nav-links');
hb.addEventListener('click',()=>{hb.classList.toggle('open');nl.classList.toggle('open');});
nl.querySelectorAll('.nav-link').forEach(l=>l.addEventListener('click',()=>{hb.classList.remove('open');nl.classList.remove('open');}));
</script>
</body>
</html>
