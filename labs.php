<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
$page = 'labs';

$loggedIn = isLoggedIn();
$pdo = getDB();
$challenges = $pdo->query("
    SELECT id, name, description, difficulty, category, points, author, download_url
    FROM challenges WHERE is_active=1
    ORDER BY FIELD(difficulty,'easy','medium','hard','pesadilla'), points ASC, name ASC
")->fetchAll();

$challenges_json = json_encode(array_map(fn($c) => [
    'id'          => (int)$c['id'],
    'name'        => $c['name'],
    'description' => $c['description'],
    'difficulty'  => $c['difficulty'],
    'category'    => $c['category'],
    'points'      => (int)$c['points'],
    'author'      => $c['author'] ?? '',
    'download_url'=> $c['download_url'] ?? '',
], $challenges));

// Traducciones para JS
$js_t = json_encode([
    'all'      => t('filter_all'),
    'easy'     => t('diff_easy'),
    'medium'   => t('diff_medium'),
    'hard'     => t('diff_hard'),
    'pesadilla' => t('diff_pesadilla'),
    'showing'  => t('showing'),
    'chal'     => t('challenges'),
    'no_res'   => t('no_results'),
    'pts'      => t('modal_points'),
    'author'   => t('modal_author'),
    'submit'   => t('modal_submit'),
    'checking' => t('modal_checking'),
    'correct'  => t('flag_correct'),
    'already'  => t('flag_already'),
    'wrong'    => t('flag_wrong'),
    'error'    => t('flag_error'),
    'anon'     => t('anonymous'),
]);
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
<title>ELITE HACK — <?= t('labs_title') ?></title>
<link rel="stylesheet" href="style.css"/>
<style>
:root{--pesadilla:#a020f0;}
@keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
main{position:relative;z-index:1;}
.page-header{margin-bottom:28px;animation:fadeUp .6s ease both;}
.controls{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:24px;animation:fadeUp .7s ease both;}
.filter-group{display:flex;border:1px solid var(--border);overflow:hidden;flex-shrink:0;}
.filter-btn{font-family:var(--display);font-size:9px;letter-spacing:2px;padding:10px 14px;cursor:pointer;background:transparent;color:var(--dim);border:none;border-right:1px solid var(--border);text-transform:uppercase;transition:all .2s;}
.filter-btn:last-child{border-right:none;}
.filter-btn:hover{color:var(--text);background:rgba(255,255,255,.04);}
.filter-btn.active{background:rgba(0,255,159,.08);color:var(--green);}
.filter-btn[data-diff="medium"].active{background:rgba(255,204,0,.08);color:var(--yellow);}
.filter-btn[data-diff="hard"].active{background:rgba(255,45,90,.08);color:var(--red);}
.filter-btn[data-diff="pesadilla"].active{background:rgba(160,32,240,.12);color:#a020f0;}
.search-wrap{position:relative;flex:1;min-width:160px;}
.si{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--dim);font-size:13px;pointer-events:none;}
.search-input{width:100%;background:var(--surface);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:12px;padding:10px 11px 10px 32px;outline:none;transition:border-color .2s;}
.search-input::placeholder{color:var(--dim);}
.search-input:focus{border-color:rgba(0,207,255,.5);}
.count{font-size:10px;color:var(--dim);white-space:nowrap;}
.count span{color:var(--green);}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:14px;}
.card{border:1px solid var(--border);background:var(--surface);padding:20px;position:relative;overflow:hidden;cursor:pointer;transition:border-color .25s,transform .25s;animation:fadeUp .5s ease both;}
.card:hover{transform:translateY(-4px);}
.card[data-diff="easy"]{--accent:var(--green);}.card[data-diff="easy"]:hover{border-color:rgba(0,255,159,.5);}
.card[data-diff="medium"]{--accent:var(--yellow);}.card[data-diff="medium"]:hover{border-color:rgba(255,204,0,.5);}
.card[data-diff="hard"]{--accent:var(--red);}.card[data-diff="hard"]:hover{border-color:rgba(255,45,90,.5);}
.card[data-diff="pesadilla"]{--accent:#a020f0;}.card[data-diff="pesadilla"]:hover{border-color:rgba(160,32,240,.8);background:rgba(160,32,240,.13);box-shadow:0 0 32px rgba(160,32,240,.35);}
.card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:var(--accent);opacity:.7;}
.cg{position:absolute;top:-28px;right:-28px;width:80px;height:80px;border-radius:50%;background:var(--accent);opacity:.04;pointer-events:none;}
.ch{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:8px;}
.ct{font-family:var(--display);font-size:12px;letter-spacing:1px;color:#fff;}
.db{font-size:8px;padding:3px 8px;letter-spacing:2px;text-transform:uppercase;border:1px solid var(--accent);color:var(--accent);white-space:nowrap;flex-shrink:0;}
.ctag{display:inline-block;font-size:8px;color:var(--dim);border:1px solid var(--border);padding:2px 7px;letter-spacing:1px;text-transform:uppercase;margin-bottom:8px;}
.cd{font-size:11px;color:var(--dim);line-height:1.7;margin-bottom:12px;}
.cf{display:flex;justify-content:space-between;align-items:center;}
.cm{font-size:9px;color:var(--dim);}
.cpts{font-family:var(--title);font-size:24px;line-height:1;color:var(--accent);}
.empty{grid-column:1/-1;text-align:center;padding:70px 20px;color:var(--dim);font-size:12px;display:none;}
.ei{font-size:36px;margin-bottom:14px;}
/* Modal */
.modal-bg{position:fixed;inset:0;z-index:300;background:rgba(0,0,0,.8);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;opacity:0;pointer-events:none;transition:opacity .25s;padding:16px;}
.modal-bg.open{opacity:1;pointer-events:all;}
.modal{background:var(--surface);border:1px solid var(--border);max-width:440px;width:100%;padding:26px;position:relative;transform:translateY(20px);transition:transform .25s;max-height:90vh;overflow-y:auto;}
.modal-bg.open .modal{transform:translateY(0);}
.mc{position:absolute;top:12px;right:12px;background:none;border:none;color:var(--dim);font-size:18px;cursor:pointer;padding:4px 8px;}
.mc:hover{color:var(--red);}
.md{font-size:9px;letter-spacing:2px;margin-bottom:5px;text-transform:uppercase;}
.mt{font-family:var(--title);font-size:clamp(26px,5vw,38px);color:#fff;margin-bottom:8px;line-height:1;}
.mdesc{font-size:11px;color:var(--dim);line-height:1.8;margin-bottom:16px;}
.mmeta{display:flex;gap:14px;font-size:10px;color:var(--dim);margin-bottom:18px;flex-wrap:wrap;}
.mmeta span{color:var(--text);}
.fl{font-size:10px;color:var(--dim);letter-spacing:2px;text-transform:uppercase;margin-bottom:6px;}
.fi{background:var(--bg);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:12px;padding:11px 13px;outline:none;transition:border-color .2s;width:100%;}
.fi::placeholder{color:var(--dim);}
.fi:focus{border-color:rgba(0,207,255,.5);}
.sb{font-family:var(--display);font-size:11px;letter-spacing:3px;padding:12px;border:none;cursor:pointer;text-transform:uppercase;transition:all .2s;background:var(--green);color:#080b10;clip-path:polygon(8px 0%,100% 0%,calc(100% - 8px) 100%,0% 100%);width:100%;}
.sb:hover{background:#fff;}
.sb:disabled{opacity:.5;cursor:not-allowed;}
.dl-link{font-size:9px;letter-spacing:2px;text-transform:uppercase;color:var(--cyan);text-decoration:none;display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border:1px solid rgba(0,207,255,.4);transition:all .2s;}
.dl-link:hover{background:rgba(0,207,255,.12);border-color:var(--cyan);box-shadow:0 0 10px rgba(0,207,255,.25);}
.fm{font-size:11px;text-align:center;padding:9px;display:none;}
.fm.ok{color:var(--green);background:rgba(0,255,159,.08);border:1px solid rgba(0,255,159,.3);display:block;}
.fm.err{color:var(--red);background:rgba(255,45,90,.08);border:1px solid rgba(255,45,90,.3);display:block;}
@media(max-width:640px){.controls{flex-direction:column;align-items:stretch;}.filter-group{width:100%;}.filter-btn{flex:1;padding:10px 6px;}.count{text-align:right;}.sb{clip-path:none;}}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="main-wrap">
  <div class="page-header">
    <div class="page-sub"><?= t('labs_sub') ?></div>
    <h1 class="page-title"><?= t('labs_title') ?></h1>
  </div>
  <div class="controls">
    <div class="filter-group">
      <button class="filter-btn active" data-diff="all" id="fa"><?= t('filter_all') ?></button>
      <button class="filter-btn" data-diff="easy"><?= t('filter_easy') ?></button>
      <button class="filter-btn" data-diff="medium"><?= t('filter_medium') ?></button>
      <button class="filter-btn" data-diff="hard"><?= t('filter_hard') ?></button>
      <button class="filter-btn" data-diff="pesadilla"><?= t('filter_pesadilla') ?></button>
    </div>
    <div class="search-wrap">
      <span class="si">⌕</span>
      <input class="search-input" type="text" placeholder="<?= t('search_placeholder') ?>" id="search"/>
    </div>
    <div class="count"><?= t('showing') ?> <span id="cnt">0</span> <?= t('challenges') ?></div>
  </div>
  <div class="grid" id="grid">
    <div class="empty" id="empty"><div class="ei">🔍</div><?= t('no_results') ?></div>
  </div>
</div>

<div class="modal-bg" id="mbg">
  <div class="modal">
    <button class="mc" id="mclose">✕</button>
    <div class="md" id="mdiff"></div>
    <div class="mt" id="mtitle"></div>
    <div class="mdesc" id="mdesc"></div>
    <div class="mmeta"><div id="mpts"></div><div id="mauthor"></div><a class="dl-link" id="mdl" href="#" download><svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg><?= t('download') ?? 'Download' ?></a></div>
    <div class="fl"><?= t('modal_flag_label') ?></div>
    <div style="display:flex;flex-direction:column;gap:9px;">
      <input class="fi" type="text" placeholder="<?= t('modal_flag_ph') ?>" id="fi"/>
      <button class="sb" id="fsub"><?= t('modal_submit') ?></button>
      <div class="fm" id="fmsg"></div>
    </div>
  </div>
</div>

<script>
const C  = <?= $challenges_json ?>;
const TX = <?= $js_t ?>;
const DC = {easy:'var(--green)',medium:'var(--yellow)',hard:'var(--red)',pesadilla:'#a020f0'};
const LOGGED_IN = <?= $loggedIn ? 'true' : 'false' ?>;

let filter='all', query='', openId=null;

function render(){
  const grid=document.getElementById('grid');
  const empty=document.getElementById('empty');
  grid.querySelectorAll('.card').forEach(c=>c.remove());
  const f=C.filter(c=>(filter==='all'||c.difficulty===filter)&&c.name.toLowerCase().includes(query.toLowerCase()));
  document.getElementById('cnt').textContent=f.length;
  empty.style.display=f.length?'none':'block';
  f.forEach((c,i)=>{
    const d=document.createElement('div');
    d.className='card'; d.dataset.diff=c.difficulty;
    d.style.animationDelay=(i*.06)+'s';
    d.innerHTML=`<div class="cg"></div>
      <div class="ch"><div class="ct">${c.name}</div><div class="db">${TX[c.difficulty]}</div></div>
      <div class="ctag">${c.category}</div>
      <div class="cd">${c.description}</div>
      <div class="cf"><div class="cm">#${String(c.id).padStart(3,'0')}</div>
      <div class="cpts">${c.points}<span style="font-size:12px;opacity:.5"> pts</span></div></div>`;
    d.addEventListener('click',()=>openModal(c));
    grid.insertBefore(d,empty);
  });
}

function openModal(c){
  openId=c.id;
  document.getElementById('mdiff').textContent=`// ${c.category.toUpperCase()} · ${TX[c.difficulty].toUpperCase()}`;
  document.getElementById('mdiff').style.color=DC[c.difficulty];
  document.getElementById('mtitle').textContent=c.name;
  document.getElementById('mdesc').textContent=c.description;
  document.getElementById('mpts').innerHTML=`${TX.pts}: <span>${c.points} pts</span>`;
  document.getElementById('mauthor').innerHTML=`${TX.author}: <span>${c.author||TX.anon}</span>`;
  const dlBtn=document.getElementById('mdl');
  if(c.download_url){
    dlBtn.href=c.download_url;
    dlBtn.setAttribute('download',c.download_url.split('/').pop());
    dlBtn.style.display='inline-flex';
  }else{
    dlBtn.style.display='none';
  }
  document.getElementById('fi').value='';
  const msg=document.getElementById('fmsg');
  msg.className='fm'; msg.textContent='';
  document.getElementById('fsub').disabled=false;
  document.getElementById('fsub').textContent=TX.submit;
  document.getElementById('mbg').classList.add('open');
}
function closeModal(){document.getElementById('mbg').classList.remove('open');}
document.getElementById('mclose').addEventListener('click',closeModal);
document.getElementById('mbg').addEventListener('click',e=>{if(e.target===e.currentTarget)closeModal();});

document.getElementById('fsub').addEventListener('click',async()=>{
  const flag=document.getElementById('fi').value.trim();
  const msg=document.getElementById('fmsg');
  const btn=document.getElementById('fsub');
  if(!flag)return;
  if(!LOGGED_IN){
    msg.className='fm err';
    msg.innerHTML='You need to <a href="login.php" style="color:var(--cyan);text-decoration:underline;">log in</a> to submit flags.';
    return;
  }
  btn.disabled=true; btn.textContent=TX.checking;
  try{
    const r=await fetch('submit_flag.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({challenge_id:openId,flag})});
    const d=await r.json();
    if(d.correct){msg.className='fm ok';msg.textContent=TX.correct+(d.points>0?` +${d.points} pts`:'');}
    else{msg.className='fm err';msg.textContent=d.message||TX.wrong;btn.disabled=false;btn.textContent=TX.submit;}
  }catch{msg.className='fm err';msg.textContent=TX.error;btn.disabled=false;btn.textContent=TX.submit;}
});

document.querySelectorAll('.filter-btn').forEach(b=>{
  b.addEventListener('click',()=>{
    document.querySelectorAll('.filter-btn').forEach(x=>x.classList.remove('active'));
    b.classList.add('active'); filter=b.dataset.diff; render();
  });
});
document.getElementById('search').addEventListener('input',e=>{query=e.target.value;render();});

const hb=document.getElementById('hamburger'),nl=document.getElementById('nav-links');
hb.addEventListener('click',()=>{hb.classList.toggle('open');nl.classList.toggle('open');});
nl.querySelectorAll('.nav-link').forEach(l=>l.addEventListener('click',()=>{hb.classList.remove('open');nl.classList.remove('open');}));

render();
</script>
</body>
</html>
