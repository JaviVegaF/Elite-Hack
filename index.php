<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
$page = 'home';

$pdo = getDB();
$total_challenges = $pdo->query("SELECT COUNT(*) FROM challenges WHERE is_active=1")->fetchColumn();
$total_users      = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_solves     = $pdo->query("SELECT COUNT(*) FROM solves")->fetchColumn();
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
<title>ELITE HACK</title>
<link rel="stylesheet" href="style.css"/>
<style>
body{display:flex;flex-direction:column;overflow-x:hidden;}
.orb{position:fixed;width:500px;height:500px;border-radius:50%;background:radial-gradient(circle,rgba(0,207,255,.13) 0%,transparent 70%);top:50%;left:50%;transform:translate(-50%,-50%);pointer-events:none;z-index:0;animation:pulse 4s ease-in-out infinite;}
.hero{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:48px 24px;position:relative;z-index:1;gap:12px;}
.hero-tag{font-size:10px;color:var(--green);letter-spacing:4px;text-transform:uppercase;border:1px solid rgba(0,255,159,.3);padding:4px 16px;display:inline-block;animation:fadeUp .6s ease both;}
h1{font-family:var(--title);font-size:clamp(64px,16vw,160px);line-height:.9;letter-spacing:4px;background:linear-gradient(135deg,#fff 0%,var(--cyan) 50%,var(--green) 100%);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;filter:drop-shadow(0 0 40px rgba(0,207,255,.3));animation:fadeUp .7s ease both;margin:8px 0;}
.subtitle{font-size:clamp(11px,2vw,13px);color:var(--dim);letter-spacing:2px;max-width:420px;line-height:1.8;animation:fadeUp .75s ease both;}
.divider{width:100px;height:1px;background:linear-gradient(90deg,transparent,var(--green),transparent);}
.btn-group{display:flex;gap:16px;margin-top:16px;animation:fadeUp .9s ease both;flex-wrap:wrap;justify-content:center;}
.btn{font-family:var(--display);font-size:12px;letter-spacing:3px;text-decoration:none;padding:13px 32px;text-transform:uppercase;border:none;transition:all .3s;display:inline-block;}
.btn--primary{background:var(--green);color:#080b10;clip-path:polygon(12px 0%,100% 0%,calc(100% - 12px) 100%,0% 100%);box-shadow:0 0 30px rgba(0,255,159,.4);}
.btn--primary:hover{background:#fff;box-shadow:0 0 50px rgba(0,255,159,.7);transform:translateY(-2px);}
.btn--secondary{background:transparent;color:var(--cyan);clip-path:polygon(12px 0%,100% 0%,calc(100% - 12px) 100%,0% 100%);border:1px solid var(--cyan);}
.btn--secondary:hover{background:rgba(0,207,255,.1);box-shadow:0 0 30px rgba(0,207,255,.4);transform:translateY(-2px);}
.stats{background:rgba(13,17,23,.95);border-top:1px solid var(--border);display:flex;align-items:center;justify-content:center;gap:clamp(16px,5vw,48px);padding:14px 24px;flex-wrap:wrap;position:relative;z-index:1;}
.stat-item{text-align:center;font-size:9px;color:var(--dim);letter-spacing:1px;}
.stat-val{display:block;font-family:var(--title);font-size:clamp(20px,3vw,28px);color:var(--green);line-height:1.1;margin-bottom:2px;}
.particles{position:fixed;inset:0;pointer-events:none;z-index:0;}
.particle{position:absolute;width:2px;height:2px;background:var(--green);border-radius:50%;animation:float linear infinite;opacity:0;}
@media(max-width:480px){.btn{clip-path:none;width:100%;text-align:center;}.btn-group{flex-direction:column;width:100%;max-width:260px;}}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="orb"></div>
<div class="particles" id="particles"></div>
<section class="hero">
  <div class="hero-tag"><?= t('home_tag') ?></div>
  <h1>ELITE<br>HACK</h1>
  <div class="divider"></div>
  <p class="subtitle"><?= t('home_subtitle') ?></p>
  <div class="btn-group">
    <a href="ranking.php" class="btn btn--primary"><?= t('home_btn_rank') ?></a>
    <a href="labs.php"    class="btn btn--secondary"><?= t('home_btn_labs') ?></a>
  </div>
</section>
<div class="stats">
  <div class="stat-item"><span class="stat-val"><?= $total_challenges ?></span><?= t('home_stat_challenges') ?></div>
  <div class="stat-item"><span class="stat-val"><?= $total_users ?></span><?= t('home_stat_users') ?></div>
  <div class="stat-item"><span class="stat-val"><?= $total_solves ?></span><?= t('home_stat_flags') ?></div>
</div>
<script>
const hb=document.getElementById('hamburger'),nl=document.getElementById('nav-links');
hb.addEventListener('click',()=>{hb.classList.toggle('open');nl.classList.toggle('open');});
nl.querySelectorAll('.nav-link').forEach(l=>l.addEventListener('click',()=>{hb.classList.remove('open');nl.classList.remove('open');}));
const pc=document.getElementById('particles');
for(let i=0;i<28;i++){const p=document.createElement('div');p.className='particle';p.style.left=Math.random()*100+'vw';p.style.animationDuration=(8+Math.random()*12)+'s';p.style.animationDelay=(Math.random()*10)+'s';if(Math.random()>.5)p.style.background='var(--cyan)';pc.appendChild(p);}
</script>
</body>
</html>
