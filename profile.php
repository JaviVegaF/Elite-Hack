<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
require_once 'helpers.php';
$page = 'profile';

requireLogin();

$pdo    = getDB();
$userId = currentUser()['id'];

// Cargar datos frescos del usuario desde BD
$userRow = $pdo->prepare("SELECT id, username, email, avatar, total_score, created_at FROM users WHERE id = ?");
$userRow->execute([$userId]);
$userRow = $userRow->fetch();

// Stats del usuario
$solved = $pdo->prepare("SELECT COUNT(*) FROM solves WHERE user_id = ?");
$solved->execute([$userId]);
$totalSolved = (int)$solved->fetchColumn();

// Amigos
$fc = $pdo->prepare("SELECT COUNT(*) FROM friendships WHERE (sender_id=? OR receiver_id=?) AND status='accepted'");
$fc->execute([$userId, $userId]);
$totalFriends = (int)$fc->fetchColumn();

// Posición en ranking
$rankStmt = $pdo->query("SELECT id, RANK() OVER (ORDER BY total_score DESC, created_at ASC) AS pos FROM users");
$rankPos  = '—';
foreach ($rankStmt->fetchAll() as $r) {
    if ((int)$r['id'] === $userId) { $rankPos = '#' . $r['pos']; break; }
}

$feedback = []; // ['type' => 'ok'|'err', 'section' => string, 'msg' => string]

// ══════════════════════════════════════════
// POST: Guardar identidad (username + email)
// ══════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'identity') {
    $newUsername = trim($_POST['username'] ?? '');
    $newEmail    = trim($_POST['email']    ?? '');

    if ($newUsername === '' || $newEmail === '') {
        $feedback = ['type'=>'err','section'=>'identity','msg'=>'Todos los campos son obligatorios.'];
    } elseif (strlen($newUsername) < 3 || strlen($newUsername) > 32) {
        $feedback = ['type'=>'err','section'=>'identity','msg'=>'El usuario debe tener entre 3 y 32 caracteres.'];
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $feedback = ['type'=>'err','section'=>'identity','msg'=>'El email no es válido.'];
    } elseif (usernameExists($pdo, $newUsername, $userId)) {
        $feedback = ['type'=>'err','section'=>'identity','msg'=>t('reg_err_user')];
    } elseif (emailExists($pdo, $newEmail, $userId)) {
        $feedback = ['type'=>'err','section'=>'identity','msg'=>t('reg_err_email')];
    } else {
        $pdo->prepare("UPDATE users SET username=?, email=? WHERE id=?")
            ->execute([$newUsername, $newEmail, $userId]);
        $_SESSION['username'] = $newUsername;
        $userRow['username']  = $newUsername;
        $userRow['email']     = $newEmail;
        $feedback = ['type'=>'ok','section'=>'identity','msg'=>t('prof_saved')];
    }
}

// ══════════════════════════════════════════
// POST: Cambiar contraseña
// ══════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'password') {
    $curPass  = $_POST['cur_password']  ?? '';
    $newPass  = $_POST['new_password']  ?? '';
    $newPass2 = $_POST['new_password2'] ?? '';

    // Verificar contraseña actual
    $row = $pdo->prepare("SELECT password_hash FROM users WHERE id=?");
    $row->execute([$userId]);
    $hash = $row->fetchColumn();

    if (!password_verify($curPass, $hash)) {
        $feedback = ['type'=>'err','section'=>'password','msg'=>t('prof_pass_wrong')];
    } elseif ($newPass !== $newPass2) {
        $feedback = ['type'=>'err','section'=>'password','msg'=>t('reg_err_match')];
    } elseif (($passErr = validatePassword($newPass)) !== null) {
        $feedback = ['type'=>'err','section'=>'password','msg'=>$passErr];
    } else {
        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$newHash, $userId]);
        $feedback = ['type'=>'ok','section'=>'password','msg'=>t('prof_pass_saved')];
    }
}

// ══════════════════════════════════════════
// SISTEMA DE AVATARES POR PUNTUACIÓN
// ══════════════════════════════════════════
$AVATARS_BASE  = ['🦊','🐺','🦅','🐍','🕷','🐉','👾','🤖','🦁','🐯'];
$AVATARS_500   = ['🐻','🦈','🦂'];
$AVATARS_1000  = ['💀','🎭','🔥','⚡','🌑','🛸'];
$AVATARS_2000  = ['👑','🌌','⚜️'];

$score   = (int)$userRow['total_score'];
$AVATARS = $AVATARS_BASE;
if ($score >= 500)  $AVATARS = array_merge($AVATARS, $AVATARS_500);
if ($score >= 1000) $AVATARS = array_merge($AVATARS, $AVATARS_1000);
if ($score >= 2000) $AVATARS = array_merge($AVATARS, $AVATARS_2000);

// Grupos bloqueados para mostrar como preview
$AVATARS_LOCKED = [];
if ($score < 500)  $AVATARS_LOCKED[] = ['avatars' => $AVATARS_500,  'req' => 500,  'label' => '500 pts'];
if ($score < 1000) $AVATARS_LOCKED[] = ['avatars' => $AVATARS_1000, 'req' => 1000, 'label' => '1000 pts'];
if ($score < 2000) $AVATARS_LOCKED[] = ['avatars' => $AVATARS_2000, 'req' => 2000, 'label' => '2000 pts — Exclusive'];

// ══════════════════════════════════════════
// SISTEMA DE TÍTULOS POR PROGRESO
// ══════════════════════════════════════════
$totalChallenges = (int)$pdo->query("SELECT COUNT(*) FROM challenges WHERE is_active=1")->fetchColumn();

$title_data = match(true) {
    $totalChallenges > 0 && $totalSolved >= $totalChallenges => [
        'label' => '[ GHOST IN THE MACHINE ]',
        'color' => '#ff2d5a',
        'glow'  => 'rgba(255,45,90,.5)',
        'desc'  => 'All labs conquered. You are the threat.',
        'icon'  => '💀',
    ],
    $totalSolved >= 2 => [
        'label' => '[ SCRIPT RUNNER ]',
        'color' => '#00cfff',
        'glow'  => 'rgba(0,207,255,.4)',
        'desc'  => 'First flags captured. The rabbit hole goes deeper.',
        'icon'  => '🐇',
    ],
    default => [
        'label' => '[ NOOB ]',
        'color' => '#3a4a5c',
        'glow'  => 'rgba(58,74,92,.3)',
        'desc'  => 'No flags captured yet. Start hacking.',
        'icon'  => '🥚',
    ],
};

// ══════════════════════════════════════════
// POST: Cambiar avatar
// ══════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'avatar') {
    $newAvatar = $_POST['avatar'] ?? '';
    if (in_array($newAvatar, $AVATARS, true)) {
        $pdo->prepare("UPDATE users SET avatar=? WHERE id=?")->execute([$newAvatar, $userId]);
        $_SESSION['avatar'] = $newAvatar;
        $userRow['avatar']  = $newAvatar;
        $feedback = ['type'=>'ok','section'=>'avatar','msg'=>t('prof_avatar_saved')];
    }
}

// ══════════════════════════════════════════
// POST: Borrar cuenta
// ══════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $confirm = trim($_POST['confirm_username'] ?? '');
    if ($confirm !== $userRow['username']) {
        $feedback = ['type'=>'err','section'=>'danger','msg'=>t('prof_delete_err')];
    } else {
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$userId]);
        logout();
    }
}

function fb(array $feedback, string $section): string {
    if (!$feedback || $feedback['section'] !== $section) return '';
    $cls  = $feedback['type'] === 'ok' ? 'msg-ok' : 'msg-err';
    $text = htmlspecialchars($feedback['msg']);
    return "<div class=\"fb-msg {$cls}\">{$text}</div>";
}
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
<title>ELITE HACK — <?= t('prof_title') ?></title>
<link rel="stylesheet" href="style.css"/>
<style>
@keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}

/* ── Layout ── */
.prof-grid {
  display: grid;
  grid-template-columns: 280px 1fr;
  gap: 24px;
  align-items: start;
}

/* ── Sidebar ── */
.prof-sidebar { display: flex; flex-direction: column; gap: 16px; }

.prof-card {
  border: 1px solid var(--border);
  background: var(--surface);
  padding: 28px;
  position: relative;
  overflow: hidden;
  animation: fadeUp .6s ease both;
}
.prof-card::before {
  content: '';
  position: absolute; top: 0; left: 0; right: 0; height: 2px;
  background: linear-gradient(90deg, var(--green), var(--cyan));
}

.prof-avatar-big {
  font-size: 64px; line-height: 1;
  text-align: center; margin-bottom: 12px;
  filter: drop-shadow(0 0 20px rgba(0,255,159,.3));
}
.prof-name {
  font-family: var(--display); font-size: 14px; letter-spacing: 2px;
  color: #fff; text-align: center; margin-bottom: 4px;
  word-break: break-all;
}
.prof-email { font-size: 10px; color: var(--dim); text-align: center; margin-bottom: 20px; }

.prof-stats { display: flex; flex-direction: column; gap: 10px; }
.stat-row {
  display: flex; justify-content: space-between; align-items: center;
  font-size: 10px; padding: 8px 0;
  border-bottom: 1px solid var(--border);
}
.stat-row:last-child { border-bottom: none; }
.stat-row .sk { color: var(--dim); letter-spacing: 1px; text-transform: uppercase; }
.stat-row .sv { color: var(--green); font-family: var(--display); font-size: 12px; }

/* ── Sections ── */
.prof-sections { display: flex; flex-direction: column; gap: 20px; }

.section {
  border: 1px solid var(--border);
  background: var(--surface);
  overflow: hidden;
  animation: fadeUp .7s ease both;
}
.section-head {
  display: flex; align-items: center; gap: 10px;
  padding: 16px 24px;
  border-bottom: 1px solid var(--border);
  background: rgba(0,255,159,.03);
  cursor: pointer; user-select: none;
}
.section-icon { font-size: 14px; }
.section-title { font-family: var(--display); font-size: 11px; letter-spacing: 3px; color: var(--text); text-transform: uppercase; }
.section-arrow { margin-left: auto; font-size: 10px; color: var(--dim); transition: transform .2s; }
.section-head.open .section-arrow { transform: rotate(180deg); }
.section-body { padding: 24px; display: none; }
.section-body.open { display: block; }

/* ── Form fields ── */
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px; }
.field:last-of-type { margin-bottom: 0; }
.field label { font-size: 10px; color: var(--dim); letter-spacing: 2px; text-transform: uppercase; }
.field input {
  background: var(--bg); border: 1px solid var(--border);
  color: var(--text); font-family: var(--mono); font-size: 13px;
  padding: 11px 14px; outline: none; transition: border-color .2s; width: 100%;
}
.field input::placeholder { color: var(--dim); }
.field input:focus { border-color: rgba(0,207,255,.5); }
.pass-hint { font-size: 9px; color: var(--dim); letter-spacing: .5px; margin-top: 3px; }

/* Strength bar */
.strength-bar { display: flex; gap: 3px; margin-top: 6px; }
.sb-seg { flex: 1; height: 3px; border-radius: 2px; background: var(--border); transition: background .3s; }
.strength-label { font-size: 9px; color: var(--dim); margin-top: 3px; letter-spacing: 1px; }

/* ── Submit btn ── */
.form-btn {
  font-family: var(--display); font-size: 11px; letter-spacing: 3px;
  padding: 11px 24px; border: none; cursor: pointer; text-transform: uppercase;
  transition: all .2s; background: var(--green); color: #080b10;
  clip-path: polygon(8px 0%,100% 0%,calc(100% - 8px) 100%,0% 100%);
  margin-top: 16px;
}
.form-btn:hover { background: #fff; }
.form-btn.cyan  { background: var(--cyan); }
.form-btn.cyan:hover { background: #fff; }
.form-btn.danger { background: var(--red); color: #fff; }
.form-btn.danger:hover { background: #fff; color: var(--red); }

/* ── Feedback msgs ── */
.fb-msg {
  font-size: 11px; padding: 9px 14px; margin-top: 14px;
  border: 1px solid; text-align: center;
}
.msg-ok  { color: var(--green); background: rgba(0,255,159,.07); border-color: rgba(0,255,159,.3); }
.msg-err { color: var(--red);   background: rgba(255,45,90,.07);  border-color: rgba(255,45,90,.3); }

/* ── Avatar picker ── */
.avatar-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(48px, 1fr));
  gap: 8px; margin-bottom: 16px;
}
.prof-rank-title {
  font-family: var(--display); font-size: 11px; letter-spacing: 2px;
  text-align: center; margin-bottom: 10px; padding: 6px 8px;
  border: 1px solid currentColor; text-transform: uppercase;
  filter: drop-shadow(0 0 8px currentColor);
}
.prof-rank-desc {
  font-size: 10px; color: var(--dim); text-align: center;
  letter-spacing: 1px; margin-top: 6px; line-height: 1.5;
  font-style: italic;
}
.av-group-label {
  display: flex; justify-content: space-between; align-items: center;
  font-family: var(--display); font-size: 9px; letter-spacing: 2px;
  text-transform: uppercase; padding: 8px 0 6px;
  border-bottom: 1px solid var(--border); margin-bottom: 10px;
}
.av-locked-label { margin-top: 16px; }
.av-req { color: var(--yellow); font-size: 9px; }
.av-opt {
  font-size: 26px; text-align: center; padding: 8px 4px;
  border: 2px solid var(--border); background: var(--bg);
  cursor: pointer; transition: all .15s; border-radius: 0;
  line-height: 1;
}
.av-opt:hover { border-color: var(--cyan); background: rgba(0,207,255,.07); transform: scale(1.1); }
.av-opt.selected { border-color: var(--green); background: rgba(0,255,159,.08); }
.av-opt-locked {
  cursor: not-allowed; opacity: .35; filter: grayscale(1);
  border-color: var(--border) !important;
}
.av-opt-locked:hover { transform: none; background: var(--bg); border-color: var(--border); }
.avatar-grid-locked { opacity: .7; }

/* ── Danger zone ── */
.danger-desc {
  font-size: 11px; color: var(--dim); line-height: 1.8;
  margin-bottom: 16px; padding: 12px;
  border: 1px solid rgba(255,45,90,.2); background: rgba(255,45,90,.04);
}
.section.danger { border-color: rgba(255,45,90,.25); }
.section.danger .section-head { background: rgba(255,45,90,.04); }
.section.danger .section-title { color: var(--red); }

/* ── Page header ── */
.page-header { margin-bottom: 32px; animation: fadeUp .6s ease both; }

/* ── RESPONSIVE ── */
@media (max-width: 860px) {
  .prof-grid { grid-template-columns: 1fr; }
  .prof-sidebar { flex-direction: row; flex-wrap: wrap; }
  .prof-card { flex: 1; min-width: 240px; }
}
@media (max-width: 540px) {
  .prof-sidebar { flex-direction: column; }
  .form-btn { clip-path: none; width: 100%; }
  .section-body { padding: 16px; }
}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="main-wrap">
  <div class="page-header">
    <div class="page-sub"><?= t('prof_sub') ?></div>
    <h1 class="page-title"><?= t('prof_title') ?></h1>
  </div>

  <div class="prof-grid">

    <!-- ── SIDEBAR ── -->
    <div class="prof-sidebar">
      <div class="prof-card">
        <!-- Título dinámico -->
        <div class="prof-rank-title" style="color:<?= $title_data['color'] ?>;text-shadow:0 0 12px <?= $title_data['glow'] ?>;">
          <?= $title_data['icon'] ?> <?= $title_data['label'] ?>
        </div>
        <div class="prof-avatar-big"><?= htmlspecialchars($userRow['avatar']) ?></div>
        <div class="prof-name"><?= htmlspecialchars($userRow['username']) ?></div>
        <div class="prof-email"><?= htmlspecialchars($userRow['email']) ?></div>
        <div class="prof-rank-desc"><?= $title_data['desc'] ?></div>
        <div class="prof-stats">
          <div class="stat-row">
            <span class="sk"><?= t('prof_stat_score') ?></span>
            <span class="sv"><?= number_format($userRow['total_score']) ?> pts</span>
          </div>
          <div class="stat-row">
            <span class="sk"><?= t('prof_stat_solved') ?></span>
            <span class="sv"><?= $totalSolved ?></span>
          </div>
          <div class="stat-row">
            <span class="sk"><?= t('prof_stat_rank') ?></span>
            <span class="sv"><?= $rankPos ?></span>
          </div>
          <div class="stat-row">
            <span class="sk"><?= t('social_friends') ?></span>
            <span class="sv"><?= $totalFriends ?></span>
          </div>
          <div class="stat-row">
            <span class="sk"><?= t('prof_stat_since') ?></span>
            <span class="sv"><?= date('d/m/Y', strtotime($userRow['created_at'])) ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- ── SECTIONS ── -->
    <div class="prof-sections">

      <!-- 1. IDENTIDAD -->
      <div class="section" id="sec-identity">
        <div class="section-head <?= (!$feedback || $feedback['section']==='identity') ? 'open' : '' ?>"
             onclick="toggleSection('identity')">
          <span class="section-icon">🪪</span>
          <span class="section-title"><?= t('prof_section_id') ?></span>
          <span class="section-arrow">▾</span>
        </div>
        <div class="section-body <?= (!$feedback || $feedback['section']==='identity') ? 'open' : '' ?>">
          <?= fb($feedback, 'identity') ?>
          <form method="POST">
            <input type="hidden" name="action" value="identity"/>
            <div class="field">
              <label><?= t('prof_username') ?></label>
              <input type="text" name="username" minlength="3" maxlength="32" required
                     value="<?= htmlspecialchars($userRow['username']) ?>"/>
            </div>
            <div class="field">
              <label><?= t('prof_email') ?></label>
              <input type="email" name="email" required
                     value="<?= htmlspecialchars($userRow['email']) ?>"/>
            </div>
            <button type="submit" class="form-btn cyan"><?= t('prof_save') ?></button>
          </form>
        </div>
      </div>

      <!-- 2. CONTRASEÑA -->
      <div class="section" id="sec-password">
        <div class="section-head <?= ($feedback && $feedback['section']==='password') ? 'open' : '' ?>"
             onclick="toggleSection('password')">
          <span class="section-icon">🔑</span>
          <span class="section-title"><?= t('prof_section_pass') ?></span>
          <span class="section-arrow">▾</span>
        </div>
        <div class="section-body <?= ($feedback && $feedback['section']==='password') ? 'open' : '' ?>">
          <?= fb($feedback, 'password') ?>
          <form method="POST">
            <input type="hidden" name="action" value="password"/>
            <div class="field">
              <label><?= t('prof_cur_pass') ?></label>
              <input type="password" name="cur_password" placeholder="••••••••" required/>
            </div>
            <div class="field">
              <label><?= t('prof_new_pass') ?></label>
              <input type="password" name="new_password" id="prof-pass" placeholder="••••••••" required/>
              <div class="strength-bar" id="psbar">
                <div class="sb-seg" id="ps1"></div><div class="sb-seg" id="ps2"></div>
                <div class="sb-seg" id="ps3"></div><div class="sb-seg" id="ps4"></div>
                <div class="sb-seg" id="ps5"></div>
              </div>
              <div class="strength-label" id="pslabel"></div>
              <div class="pass-hint"><?= t('pass_hint') ?></div>
            </div>
            <div class="field">
              <label><?= t('prof_new_pass2') ?></label>
              <input type="password" name="new_password2" placeholder="••••••••" required/>
            </div>
            <button type="submit" class="form-btn"><?= t('prof_change_pass') ?></button>
          </form>
        </div>
      </div>

      <!-- 3. AVATAR -->
      <div class="section" id="sec-avatar">
        <div class="section-head <?= ($feedback && $feedback['section']==='avatar') ? 'open' : '' ?>"
             onclick="toggleSection('avatar')">
          <span class="section-icon">🎭</span>
          <span class="section-title"><?= t('prof_section_avatar') ?></span>
          <span class="section-arrow">▾</span>
        </div>
        <div class="section-body <?= ($feedback && $feedback['section']==='avatar') ? 'open' : '' ?>">
          <?= fb($feedback, 'avatar') ?>
          <form method="POST" id="avatar-form">
            <input type="hidden" name="action" value="avatar"/>
            <input type="hidden" name="avatar" id="avatar-input" value="<?= htmlspecialchars($userRow['avatar']) ?>"/>

            <!-- Avatares desbloqueados -->
            <div class="av-group-label">
              <span style="color:var(--green)">✓ Unlocked</span>
              <span style="color:var(--dim);font-size:9px"><?= $score ?> pts</span>
            </div>
            <div class="avatar-grid">
              <?php foreach ($AVATARS as $av): ?>
                <div class="av-opt <?= $av === $userRow['avatar'] ? 'selected' : '' ?>"
                     onclick="selectAvatar('<?= $av ?>', this)"><?= $av ?></div>
              <?php endforeach; ?>
            </div>

            <!-- Grupos bloqueados -->
            <?php foreach ($AVATARS_LOCKED as $group): ?>
              <div class="av-group-label av-locked-label">
                <span style="color:var(--red)">🔒 Locked</span>
                <span class="av-req">Requires <?= $group['label'] ?></span>
              </div>
              <div class="avatar-grid avatar-grid-locked">
                <?php foreach ($group['avatars'] as $av): ?>
                  <div class="av-opt av-opt-locked" title="Unlock at <?= $group['label'] ?>"><?= $av ?></div>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>

            <button type="submit" class="form-btn" style="margin-top:16px"><?= t('prof_avatar_save') ?></button>
          </form>
        </div>
      </div>

      <!-- 4. ZONA DE PELIGRO -->
      <div class="section danger" id="sec-danger">
        <div class="section-head <?= ($feedback && $feedback['section']==='danger') ? 'open' : '' ?>"
             onclick="toggleSection('danger')">
          <span class="section-icon">⚠️</span>
          <span class="section-title"><?= t('prof_section_danger') ?></span>
          <span class="section-arrow">▾</span>
        </div>
        <div class="section-body <?= ($feedback && $feedback['section']==='danger') ? 'open' : '' ?>">
          <?= fb($feedback, 'danger') ?>
          <div class="danger-desc"><?= t('prof_delete_desc') ?></div>
          <form method="POST" onsubmit="return confirmDelete(event)">
            <input type="hidden" name="action" value="delete"/>
            <div class="field">
              <label><?= t('prof_delete_confirm') ?></label>
              <input type="text" name="confirm_username" id="confirm-user"
                     placeholder="<?= htmlspecialchars($userRow['username']) ?>" autocomplete="off"/>
            </div>
            <button type="submit" class="form-btn danger"><?= t('prof_delete_btn') ?></button>
          </form>
        </div>
      </div>

    </div><!-- /prof-sections -->
  </div><!-- /prof-grid -->
</div>

<script>
// ── Hamburger ──
const hb=document.getElementById('hamburger'),nl=document.getElementById('nav-links');
if(hb&&nl){hb.addEventListener('click',()=>{hb.classList.toggle('open');nl.classList.toggle('open');});nl.querySelectorAll('.nav-link').forEach(l=>l.addEventListener('click',()=>{hb.classList.remove('open');nl.classList.remove('open');}));}

// ── Accordion sections ──
function toggleSection(id) {
  const head = document.querySelector(`#sec-${id} .section-head`);
  const body = document.querySelector(`#sec-${id} .section-body`);
  head.classList.toggle('open');
  body.classList.toggle('open');
}

// ── Avatar picker ──
function selectAvatar(emoji, el) {
  document.querySelectorAll('.av-opt').forEach(x => x.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('avatar-input').value = emoji;
  // Preview en sidebar
  document.querySelector('.prof-avatar-big').textContent = emoji;
}

// ── Indicador fuerza contraseña ──
const pinp = document.getElementById('prof-pass');
const psegs = ['ps1','ps2','ps3','ps4','ps5'].map(id => document.getElementById(id));
const pslabel = document.getElementById('pslabel');
const levels = [
  {color:'var(--red)',    label:'<?= $lang==="es"?"Muy débil":"Very weak" ?>'},
  {color:'#ff7a00',      label:'<?= $lang==="es"?"Débil":"Weak" ?>'},
  {color:'var(--yellow)',label:'<?= $lang==="es"?"Regular":"Fair" ?>'},
  {color:'var(--cyan)',  label:'<?= $lang==="es"?"Fuerte":"Strong" ?>'},
  {color:'var(--green)', label:'<?= $lang==="es"?"Muy fuerte":"Very strong" ?>'},
];
if(pinp){
  pinp.addEventListener('input', () => {
    const v = pinp.value;
    let score = 0;
    if(v.length>=8)score++;
    if(/[A-Z]/.test(v))score++;
    if(/[a-z]/.test(v))score++;
    if(/[0-9]/.test(v))score++;
    if(/[\W_]/.test(v))score++;
    psegs.forEach((s,i)=>{s.style.background=i<score?levels[score-1].color:'var(--border)';});
    pslabel.textContent = v.length > 0 ? levels[score>0?score-1:0].label : '';
    pslabel.style.color = v.length > 0 ? levels[score>0?score-1:0].color : 'var(--dim)';
  });
}

// ── Confirmación borrado ──
function confirmDelete(e) {
  const val = document.getElementById('confirm-user').value;
  const username = '<?= addslashes($userRow['username']) ?>';
  if (val !== username) return true; // dejar que PHP muestre el error
  return confirm('<?= $lang==="es"?"¿Estás completamente seguro? Esta acción no se puede deshacer.":"Are you absolutely sure? This action cannot be undone." ?>');
}
</script>
</body>
</html>
