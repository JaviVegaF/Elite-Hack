<?php
// navbar.php —>> Es el navbar que tienen todos los apartdos de la web
$user       = currentUser();
$currentUrl = strtok($_SERVER['REQUEST_URI'], '?');

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME']));
$navbarDir = str_replace('\\', '/', __DIR__);
$depth     = ($scriptDir !== $navbarDir) ? '../' : '';
$ajaxUrl   = $depth . 'friends_ajax.php';

$langOptions = [
    'es'=>'🇪🇸 ES','en'=>'🇬🇧 EN','fr'=>'🇫🇷 FR',
    'de'=>'🇩🇪 DE','it'=>'🇮🇹 IT','pt'=>'🇧🇷 PT',
    'ja'=>'🇯🇵 JA','zh'=>'🇨🇳 ZH','ar'=>'🇸🇦 AR',
];
?>
<nav class="navbar" id="navbar">
  <div class="nav-inner">
    <a class="nav-logo" href="<?= $depth ?>index.php">ELITE<em>&nbsp;HACK</em></a>

    <button class="nav-hamburger" id="hamburger" aria-label="Menu" type="button">
      <span></span><span></span><span></span>
    </button>

    <div class="nav-links" id="nav-links">
      <a class="nav-link <?= $page==='home'    ?'active':'' ?>" href="<?= $depth ?>index.php">⌂ <?= t('nav_home') ?></a>
      <a class="nav-link <?= $page==='ranking' ?'active':'' ?>" href="<?= $depth ?>ranking.php">▫︎ <?= t('nav_ranking') ?></a>
      <a class="nav-link <?= $page==='labs'    ?'active':'' ?>" href="<?= $depth ?>labs.php">▫︎ <?= t('nav_labs') ?></a>
      <a class="nav-link <?= $page==='academy' ?'active':'' ?>" href="<?= $depth ?>academy.php">▫︎ <?= t('nav_academy') ?></a>
      <a class="nav-link <?= $page==='rutas'   ?'active':'' ?>" href="<?= $depth ?>rutas.php">▫︎ <?= t('nav_rutas') ?></a>
      <a class="nav-link <?= $page==='contact' ?'active':'' ?>" href="<?= $depth ?>contact.php">▫︎ <?= t('nav_contact') ?></a>

      <div class="nav-sep"></div>

      <!-- Selector de idioma -->
      <div class="nav-lang-wrap" id="lang-wrap">
        <button class="nav-link nav-lang-btn" id="lang-btn" type="button">
          <?= $langOptions[$lang] ?> <span style="font-size:8px;opacity:.6">▾</span>
        </button>
        <div class="nav-lang-drop" id="lang-drop">
          <?php foreach($langOptions as $code => $label): if($code !== $lang): ?>
            <a href="<?= $currentUrl ?>?lang=<?= $code ?>"><?= $label ?></a>
          <?php endif; endforeach; ?>
        </div>
      </div>

      <?php if ($user): ?>
        <!-- Menú social -->
        <div class="nav-social-wrap" id="social-wrap">
          <button class="nav-social-btn" id="social-btn" type="button">
            ☰
            <span class="social-badge" id="social-count" style="display:none">0</span>
          </button>
          <div class="social-panel" id="social-panel">
            <a class="sp-users-link" href="<?= $depth ?>users_browse.php">
              <span class="sp-users-icon">👥</span>
              <span><?= t('nav_users') ?></span>
              <span class="sp-arrow">→</span>
            </a>
            <div class="sp-divider">
              <span><?= t('social_requests') ?></span>
              <span class="sp-count-lbl" id="sp-count-lbl" style="display:none"></span>
            </div>
            <div id="sp-list">
              <div class="sp-empty"><?= t('social_no_req') ?></div>
            </div>
          </div>
        </div>

        <!-- Avatar + dropdown -->
        <div class="nav-user" tabindex="0">
          <span class="nav-avatar"><?= htmlspecialchars($user['avatar']) ?></span>
          <a class="nav-username" href="<?= $depth ?>profile.php"><?= htmlspecialchars($user['username']) ?></a>
          <span class="nav-chevron">▾</span>
          <div class="nav-dropdown">
            <a href="<?= $depth ?>profile.php">⚙ <?= t('nav_profile') ?></a>
            <a href="<?= $depth ?>logout.php">⏻ <?= t('nav_logout') ?></a>
          </div>
        </div>

      <?php else: ?>
        <a class="nav-link nav-cta <?= $page==='login'?'active':'' ?>" href="<?= $depth ?>login.php"><?= t('nav_login') ?></a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<style>
/* ── Base navbar ── */
.navbar{position:sticky;top:0;z-index:200;background:rgba(8,11,16,.96);border-bottom:1px solid var(--border);backdrop-filter:blur(16px);}
.nav-inner{max-width:1100px;margin:0 auto;display:flex;align-items:center;padding:0 24px;height:60px;gap:4px;position:relative;}
.nav-logo{font-family:var(--title);font-size:24px;letter-spacing:2px;text-decoration:none;flex-shrink:0;margin-right:auto;background:linear-gradient(135deg,#fff 30%,var(--green));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
.nav-logo em{font-style:normal;-webkit-text-fill-color:var(--green);}
.nav-links{display:flex;align-items:center;gap:2px;}
.nav-link{font-family:var(--display);font-size:10px;letter-spacing:2px;text-transform:uppercase;text-decoration:none;padding:7px 12px;color:var(--dim);border:1px solid transparent;transition:all .2s;display:flex;align-items:center;gap:5px;white-space:nowrap;}
.nav-link:hover{color:var(--text);border-color:var(--border);background:rgba(255,255,255,.04);}
.nav-link.active{color:var(--green);border-color:rgba(0,255,159,.35);background:rgba(0,255,159,.06);}
.nav-sep{width:1px;height:22px;background:var(--border);margin:0 4px;flex-shrink:0;}
.nav-cta{background:var(--green);color:#080b10!important;border-color:transparent!important;clip-path:polygon(8px 0%,100% 0%,calc(100% - 8px) 100%,0% 100%);margin-left:4px;}
.nav-cta:hover{background:#fff!important;}
.nav-user{position:relative;display:flex;align-items:center;gap:8px;padding:6px 12px;cursor:pointer;margin-left:4px;border:1px solid rgba(0,255,159,.3);background:rgba(0,255,159,.05);transition:all .2s;flex-shrink:0;}
.nav-user:hover,.nav-user:focus{border-color:rgba(0,255,159,.6);background:rgba(0,255,159,.1);}
.nav-user:hover .nav-dropdown,.nav-user:focus .nav-dropdown{display:block;}
.nav-avatar{font-size:16px;line-height:1;}
.nav-username{font-family:var(--display);font-size:10px;letter-spacing:2px;color:var(--green);text-decoration:none;}
.nav-username:hover{text-decoration:underline;}
.nav-chevron{font-size:9px;color:var(--dim);}
.nav-dropdown{display:none;position:absolute;top:calc(100% + 6px);right:0;background:var(--surface);border:1px solid var(--border);min-width:160px;z-index:300;}
.nav-dropdown a{display:block;padding:11px 16px;font-family:var(--display);font-size:10px;letter-spacing:2px;color:var(--dim);text-decoration:none;text-transform:uppercase;transition:all .15s;}
.nav-dropdown a:hover{color:var(--red);background:rgba(255,45,90,.06);}

/* ── Hamburger ── */
.nav-hamburger{display:none;flex-direction:column;justify-content:center;gap:5px;background:none;border:1px solid var(--border);padding:8px 10px;cursor:pointer;flex-shrink:0;width:40px;height:40px;}
.nav-hamburger span{display:block;width:20px;height:2px;background:var(--green);transition:all .3s;transform-origin:center;}
.nav-hamburger.open span:nth-child(1){transform:translateY(7px) rotate(45deg);}
.nav-hamburger.open span:nth-child(2){opacity:0;transform:scaleX(0);}
.nav-hamburger.open span:nth-child(3){transform:translateY(-7px) rotate(-45deg);}

/* Selector de idioma */
.nav-lang-wrap{position:relative;}
.nav-lang-btn{font-family:var(--display);font-size:10px;letter-spacing:1px;background:transparent;border:1px solid var(--border);color:var(--dim);padding:7px 11px;cursor:pointer;white-space:nowrap;transition:all .2s;font-family:inherit;}
.nav-lang-btn:hover{color:var(--cyan);border-color:rgba(0,207,255,.4);background:rgba(0,207,255,.05);}
.nav-lang-drop{display:none;position:absolute;top:calc(100% + 6px);right:0;background:var(--surface);border:1px solid var(--border);min-width:110px;z-index:300;}
.nav-lang-drop a{display:block;padding:9px 14px;font-family:var(--display);font-size:10px;letter-spacing:1px;color:var(--dim);text-decoration:none;transition:all .15s;}
.nav-lang-drop a:hover{color:var(--cyan);background:rgba(0,207,255,.06);}
.nav-lang-wrap.open .nav-lang-drop{display:block;}

/*   menu de amigos  */
.nav-social-wrap{position:relative;}
.nav-social-btn{background:transparent;border:1px solid var(--border);color:var(--dim);padding:7px 12px;cursor:pointer;font-size:15px;line-height:1;position:relative;transition:all .2s;display:flex;align-items:center;gap:5px;}
.nav-social-btn:hover{color:var(--text);border-color:rgba(255,255,255,.2);}
.nav-social-wrap.open .nav-social-btn{color:var(--green);border-color:rgba(0,255,159,.4);}
.nav-social-btn.has-requests{color:var(--green)!important;border-color:rgba(0,255,159,.4)!important;animation:btnGlow 2s ease-in-out infinite;}
@keyframes btnGlow{0%,100%{box-shadow:none;}50%{box-shadow:0 0 8px rgba(0,255,159,.3);}}
.social-badge{background:var(--red);color:#fff;font-family:var(--display);font-size:8px;padding:1px 5px;border-radius:10px;position:absolute;top:-5px;right:-5px;min-width:16px;text-align:center;line-height:1.4;animation:badgePulse 1.5s ease-in-out infinite;}
@keyframes badgePulse{0%,100%{box-shadow:0 0 0 0 rgba(255,45,90,.7);}50%{box-shadow:0 0 0 6px rgba(255,45,90,0);}}
.social-panel{display:none;position:absolute;top:calc(100% + 8px);right:0;background:var(--surface);border:1px solid var(--border);width:310px;z-index:400;box-shadow:0 12px 40px rgba(0,0,0,.6);}
.nav-social-wrap.open .social-panel{display:block;}
.sp-users-link{display:flex;align-items:center;gap:12px;padding:14px 18px;text-decoration:none;border-bottom:1px solid var(--border);transition:background .15s;}
.sp-users-link:hover{background:rgba(0,207,255,.06);}
.sp-users-icon{font-size:18px;}
.sp-users-link span:nth-child(2){font-family:var(--display);font-size:10px;letter-spacing:2px;color:var(--text);text-transform:uppercase;flex:1;}
.sp-arrow{color:var(--dim);font-size:12px;}
.sp-users-link:hover .sp-arrow{color:var(--cyan);}
.sp-divider{display:flex;justify-content:space-between;align-items:center;padding:10px 18px 8px;font-family:var(--display);font-size:8px;letter-spacing:3px;color:var(--dim);text-transform:uppercase;}
.sp-count-lbl{background:var(--red);color:#fff;font-size:8px;padding:1px 7px;border-radius:10px;}
.sp-empty{padding:18px;text-align:center;font-size:11px;color:var(--dim);}
.sp-item{display:flex;align-items:center;gap:10px;padding:10px 16px;border-top:1px solid var(--border);transition:background .15s;}
.sp-item:hover{background:rgba(255,255,255,.02);}
.sp-avatar{font-size:22px;flex-shrink:0;}
.sp-info{flex:1;min-width:0;}
.sp-name{font-size:12px;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-decoration:none;display:block;margin-bottom:2px;}
.sp-name:hover{color:var(--green);}
.sp-time{font-size:9px;color:var(--dim);}
.sp-actions{display:flex;gap:4px;flex-shrink:0;}
.sp-accept,.sp-reject{font-family:var(--display);font-size:8px;letter-spacing:1px;padding:5px 9px;border:none;cursor:pointer;transition:all .15s;text-transform:uppercase;}
.sp-accept{background:var(--green);color:#080b10;}
.sp-accept:hover{background:#fff;}
.sp-reject{background:transparent;color:var(--dim);border:1px solid var(--border);}
.sp-reject:hover{color:var(--red);border-color:rgba(255,45,90,.4);}

/* ── MOBILE: navbar en 2 filas, siempre visible ── */
@media(max-width:768px){
  .nav-hamburger{display:none !important;}

  /* Primera fila: logo + user/login */
  .navbar{padding-bottom:0;}
  .nav-inner{
    flex-wrap:wrap;
    height:auto;
    padding:10px 16px 0;
    gap:0;
  }
  .nav-logo{
    flex:1;
    font-size:20px;
    padding-bottom:10px;
  }

  /* Acciones de usuario (avatar / login) — pegadas al logo */
  .nav-user{
    margin-left:0;
    padding:6px 10px;
    border-radius:0;
    flex-shrink:0;
  }
  .nav-chevron{display:none;}
  .nav-dropdown{
    position:absolute;
    top:110px;right:16px;
    border:1px solid var(--border);
    background:var(--surface);
    z-index:600;
  }
  .nav-username{font-size:9px;letter-spacing:1px;}
  .nav-cta{
    clip-path:none;margin:0;
    font-size:9px;padding:7px 12px;
    align-self:center;
  }

  /* Segunda fila: todos los links + lang + social scrollables */
  .nav-links{
    display:flex !important;         /* Que siempre esté visible */
    flex-direction:row;
    align-items:center;
    width:100%;
    overflow-x:auto;
    overflow-y:hidden;
    -webkit-overflow-scrolling:touch;
    scrollbar-width:none;
    gap:0;
    padding:0;
    border-top:1px solid var(--border);
    margin-top:0;
    position:static;
    background:transparent;
    box-shadow:none;
    flex-wrap:nowrap;
  }
  .nav-links::-webkit-scrollbar{display:none;}

  /* Links individuales  */
  .nav-link{
    font-size:9px;
    letter-spacing:1px;
    padding:10px 10px;
    white-space:nowrap;
    border:none;
    border-bottom:2px solid transparent;
    border-radius:0;
    flex-shrink:0;
  }
  .nav-link.active{
    border-bottom-color:var(--green);
    background:transparent;
    border-top:none;border-left:none;border-right:none;
  }
  .nav-link:hover{background:rgba(255,255,255,.04);}

  /* Separador vertical en móvil */
  .nav-sep{
    width:1px;height:20px;
    background:var(--border);
    margin:0 2px;
    flex-shrink:0;
  }

  .nav-lang-wrap{flex-shrink:0;}
  .nav-lang-btn{
    font-size:9px;letter-spacing:0;
    padding:10px 8px;border:none;
    white-space:nowrap;
  }
  .nav-lang-drop{
    position:absolute;
    top:auto;bottom:auto;
    right:0;left:auto;
    margin-top:4px;
  }

  /* Social compacto */
  .nav-social-wrap{flex-shrink:0;}
  .nav-social-btn{
    padding:10px 10px;
    border:none;
    font-size:14px;
  }
  .social-panel{
    position:fixed;
    top:110px;right:8px;left:8px;
    width:auto;
    max-height:60vh;
    overflow-y:auto;
    z-index:600;
  }

  /* Ocultar separador de texto que no cabe */
  .nav-link span[style*="opacity"]{display:none;}
}
</style>

<script>
(function(){
  var hb = document.getElementById('hamburger');
  var nl = document.getElementById('nav-links');
  if (!hb || !nl) return;

  hb.addEventListener('click', function(e) {
    e.stopPropagation();
    hb.classList.toggle('open');
    nl.classList.toggle('open');
  });

  // Cerrar al pulsar un enlace
  nl.querySelectorAll('a').forEach(function(l) {
    l.addEventListener('click', function() {
      hb.classList.remove('open');
      nl.classList.remove('open');
    });
  });

  // Cerrar al pulsar fuera
  document.addEventListener('click', function(e) {
    if (!nl.contains(e.target) && e.target !== hb) {
      hb.classList.remove('open');
      nl.classList.remove('open');
    }
  });
})();

(function(){
  var lb = document.getElementById('lang-btn');
  var lw = document.getElementById('lang-wrap');
  if (!lb || !lw) return;
  lb.addEventListener('click', function(e) { e.stopPropagation(); lw.classList.toggle('open'); });
  document.addEventListener('click', function() { lw.classList.remove('open'); });
})();

(function(){
  var socialBtn  = document.getElementById('social-btn');
  var socialWrap = document.getElementById('social-wrap');
  var spList     = document.getElementById('sp-list');
  var spBadge    = document.getElementById('social-count');
  var spCountLbl = document.getElementById('sp-count-lbl');
  var AJAX_URL   = '<?= addslashes($ajaxUrl) ?>';

  if (!socialBtn) return; // no logueado

  function timeSince(dateStr) {
    var diff = Math.floor((Date.now() - new Date(dateStr).getTime()) / 1000);
    if (diff < 60)    return diff + 's';
    if (diff < 3600)  return Math.floor(diff/60) + 'm';
    if (diff < 86400) return Math.floor(diff/3600) + 'h';
    return Math.floor(diff/86400) + 'd';
  }

  async function loadRequests() {
    try {
      var fd = new FormData();
      fd.append('action', 'get_requests');
      var r = await fetch(AJAX_URL, { method:'POST', body:fd });
      var d = await r.json();
      if (!d.ok) return;

      if (d.count > 0) {
        spBadge.textContent = d.count;
        spBadge.style.display = 'block';
        spCountLbl.textContent = d.count;
        spCountLbl.style.display = 'inline';
        socialBtn.classList.add('has-requests');

        spList.innerHTML = d.requests.map(function(req) {
          return '<div class="sp-item" id="spitem-' + req.sender_id + '">' +
            '<div class="sp-avatar">' + req.avatar + '</div>' +
            '<div class="sp-info">' +
              '<a class="sp-name" href="user_profile.php?id=' + req.sender_id + '">' + req.username + '</a>' +
              '<div class="sp-time">' + timeSince(req.created_fmt || req.created_at) + '</div>' +
            '</div>' +
            '<div class="sp-actions">' +
              '<button class="sp-accept" onclick="window.handleReq(' + req.sender_id + ',\'accept\')">✓</button>' +
              '<button class="sp-reject" onclick="window.handleReq(' + req.sender_id + ',\'reject\')">✕</button>' +
            '</div>' +
          '</div>';
        }).join('');
      } else {
        spBadge.style.display = 'none';
        spCountLbl.style.display = 'none';
        socialBtn.classList.remove('has-requests');
        spList.innerHTML = '<div class="sp-empty"><?= addslashes(t('social_no_req')) ?></div>';
      }
    } catch(e) { console.error('loadRequests error:', e); }
  }

  window.handleReq = async function(uid, action) {
    var fd = new FormData();
    fd.append('action', action);
    fd.append('uid', uid);
    try {
      var r = await fetch(AJAX_URL, { method:'POST', body:fd });
      var d = await r.json();
      if (d.ok) {
        var el = document.getElementById('spitem-' + uid);
        if (el) el.remove();
        loadRequests();
      }
    } catch(e) {}
  };

  socialBtn.addEventListener('click', function(e) {
    e.stopPropagation();
    socialWrap.classList.toggle('open');
    if (socialWrap.classList.contains('open')) loadRequests();
  });
  document.addEventListener('click', function(e) {
    if (socialWrap && !socialWrap.contains(e.target)) socialWrap.classList.remove('open');
  });

  loadRequests();
  setInterval(loadRequests, 10000);
})();
</script>

<?php include __DIR__ . '/chat_widget.php'; ?>
