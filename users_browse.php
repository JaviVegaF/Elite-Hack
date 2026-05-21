<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
$page = 'users';
requireLogin();

$pdo  = getDB();
$myId = (int)currentUser()['id'];

$search = trim($_GET['q'] ?? '');
$tab    = $_GET['tab'] ?? 'all'; // 'all' | 'friends'

$params = [];
$where  = ['u.id != ?'];
$params[] = $myId;

if ($search) {
    $where[]  = "u.username LIKE ?";
    $params[] = "%$search%";
}

// Si el tab es 'friends', filtrar solo amigos aceptados
if ($tab === 'friends') {
    $where[] = "f.status = 'accepted'";
}

$users = $pdo->prepare("
    SELECT u.id, u.username, u.avatar, u.total_score, u.created_at,
           (SELECT COUNT(*) FROM solves WHERE user_id=u.id) AS solves,
           f.status AS friend_status, f.sender_id AS friend_sender
    FROM users u
    LEFT JOIN friendships f ON (
        (f.sender_id=u.id AND f.receiver_id=?) OR
        (f.receiver_id=u.id AND f.sender_id=?)
    )
    WHERE " . implode(' AND ', $where) . "
    ORDER BY u.total_score DESC, u.created_at ASC
");
$params = array_merge([$myId, $myId], $params);
$users->execute($params);
$userList = $users->fetchAll();

// Contar amigos totales
$friendCountStmt = $pdo->prepare("SELECT COUNT(*) FROM friendships WHERE (sender_id=? OR receiver_id=?) AND status='accepted'");
$friendCountStmt->execute([$myId, $myId]);
$friendTotal = (int)$friendCountStmt->fetchColumn();

$total = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

function friendStatusFor(array $u, int $myId): string {
    if (!$u['friend_status']) return 'none';
    if ($u['friend_status'] === 'accepted') return 'accepted';
    if ($u['friend_status'] === 'pending') {
        return ((int)$u['friend_sender'] === $myId) ? 'pending_sent' : 'pending_received';
    }
    return 'none';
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
<title>ELITE HACK — <?= t('users_title') ?></title>
<link rel="stylesheet" href="style.css"/>
<style>
@keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
main{position:relative;z-index:1;}
.page-header{margin-bottom:32px;animation:fadeUp .6s ease both;}

/* Search bar */
.users-controls{display:flex;align-items:center;gap:14px;margin-bottom:28px;flex-wrap:wrap;animation:fadeUp .65s ease both;}
.search-big{position:relative;flex:1;max-width:500px;}
.search-big::before{content:'⌕';position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--dim);font-size:16px;pointer-events:none;}
.search-big input{width:100%;background:var(--surface);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:13px;padding:12px 14px 12px 40px;outline:none;transition:border-color .2s;}
.search-big input:focus{border-color:rgba(0,207,255,.5);}
.search-big input::placeholder{color:var(--dim);}
.users-count{font-size:11px;color:var(--dim);margin-left:auto;white-space:nowrap;}
.users-count span{color:var(--green);font-family:var(--display);}
/* Tabs */
.tab-group{display:flex;border:1px solid var(--border);overflow:hidden;flex-shrink:0;}
.tab-btn{font-family:var(--display);font-size:9px;letter-spacing:2px;padding:10px 18px;cursor:pointer;background:transparent;color:var(--dim);border:none;border-right:1px solid var(--border);text-transform:uppercase;transition:all .2s;text-decoration:none;display:block;}
.tab-btn:last-child{border-right:none;}
.tab-btn:hover{color:var(--text);background:rgba(255,255,255,.03);}
.tab-btn.active{background:rgba(0,255,159,.08);color:var(--green);}
.tab-btn.tab-friends.active{background:rgba(0,207,255,.08);color:var(--cyan);}

/* Grid */
.users-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;}

/* User card */
.user-card{
  border:1px solid var(--border);background:var(--surface);
  padding:22px;display:flex;flex-direction:column;align-items:center;
  text-align:center;position:relative;overflow:hidden;
  transition:all .25s;animation:fadeUp .5s ease both;
}
.user-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,var(--green),var(--cyan));opacity:.5;}
.user-card:hover{transform:translateY(-4px);border-color:rgba(0,207,255,.3);}
.uc-avatar{font-size:48px;margin-bottom:10px;line-height:1;}
.uc-name{font-family:var(--display);font-size:12px;letter-spacing:2px;color:#fff;margin-bottom:4px;}
.uc-score{font-family:var(--title);font-size:24px;color:var(--green);line-height:1;margin-bottom:4px;}
.uc-sub{font-size:10px;color:var(--dim);letter-spacing:1px;margin-bottom:14px;}
.uc-actions{display:flex;gap:8px;width:100%;margin-top:auto;}
.uc-btn{flex:1;font-family:var(--display);font-size:9px;letter-spacing:1px;padding:8px;border:none;cursor:pointer;text-transform:uppercase;transition:all .2s;text-decoration:none;display:flex;align-items:center;justify-content:center;gap:4px;}
.uc-profile{background:transparent;color:var(--dim);border:1px solid var(--border);}
.uc-profile:hover{color:var(--text);border-color:var(--text);}
.uc-add    {background:var(--green);color:#080b10;}
.uc-add:hover{background:#fff;}
.uc-pending{background:transparent;color:var(--dim);border:1px solid var(--border);cursor:not-allowed;opacity:.6;}
.uc-friends{background:transparent;color:var(--green);border:1px solid rgba(0,255,159,.3);}
.uc-friends:hover{color:var(--red);border-color:rgba(255,45,90,.3);}
.uc-incoming{background:var(--cyan);color:#080b10;}
.uc-incoming:hover{background:#fff;}

/* Badge rank position */
.uc-rank{position:absolute;top:12px;right:12px;font-family:var(--display);font-size:8px;letter-spacing:1px;color:var(--dim);border:1px solid var(--border);padding:2px 6px;}

.no-users{grid-column:1/-1;text-align:center;padding:60px;color:var(--dim);font-size:12px;letter-spacing:2px;border:1px solid var(--border);}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="main-wrap">
  <div class="page-header">
    <div class="page-sub"><?= t('users_sub') ?></div>
    <h1 class="page-title" style="background:linear-gradient(135deg,#fff,var(--cyan));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
      <?= t('users_title') ?>
    </h1>
  </div>

  <div class="users-controls">
    <!-- Tabs Usuarios / Amigos -->
    <div class="tab-group">
      <a class="tab-btn <?= $tab==='all'?'active':'' ?>"
         href="?tab=all<?= $search?"&q=".urlencode($search):'' ?>">
        👥 <?= t('nav_users') ?> <span style="opacity:.6;font-size:8px">(<?= $total - 1 ?>)</span>
      </a>
      <a class="tab-btn tab-friends <?= $tab==='friends'?'active':'' ?>"
         href="?tab=friends<?= $search?"&q=".urlencode($search):'' ?>">
        🤝 <?= t('social_friends') ?> <span style="opacity:.6;font-size:8px">(<?= $friendTotal ?>)</span>
      </a>
    </div>

    <form method="GET" class="search-big">
      <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>"/>
      <input type="text" name="q" placeholder="<?= t('users_search') ?>"
             value="<?= htmlspecialchars($search) ?>" id="search-input" autocomplete="off"/>
    </form>
    <div class="users-count">
      <?= t('users_all') ?>: <span><?= count($userList) ?></span>
    </div>
  </div>

  <div class="users-grid" id="users-grid">
    <?php if (empty($userList)): ?>
      <div class="no-users">
        <?php if($tab === 'friends'): ?>
          // <?= t('social_no_req') !== t('social_no_req') ? '' : '' ?><?= t('social_friends') ?> — 0
        <?php else: ?>
          // <?= htmlspecialchars($search) ?> — no results
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php foreach ($userList as $i => $u):
      $fs = friendStatusFor($u, $myId);
    ?>
      <div class="user-card" style="animation-delay:<?= $i*.04 ?>s" data-name="<?= strtolower(htmlspecialchars($u['username'])) ?>">
        <div class="uc-rank">#<?= $i+1 ?></div>
        <div class="uc-avatar"><?= htmlspecialchars($u['avatar']) ?></div>
        <div class="uc-name"><?= htmlspecialchars($u['username']) ?></div>
        <div class="uc-score"><?= number_format($u['total_score']) ?></div>
        <div class="uc-sub"><?= $u['solves'] ?> labs · pts</div>
        <div class="uc-actions">
          <a class="uc-btn uc-profile" href="user_profile.php?id=<?= $u['id'] ?>">👁 <?= t('nav_profile') ?></a>

          <?php if ($fs === 'none'): ?>
            <button class="uc-btn uc-add" onclick="addFriend(<?= $u['id'] ?>, this)">➕ <?= t('social_add') ?></button>

          <?php elseif ($fs === 'pending_sent'): ?>
            <button class="uc-btn uc-pending" disabled>⏳ <?= t('social_pending') ?></button>

          <?php elseif ($fs === 'pending_received'): ?>
            <button class="uc-btn uc-incoming" onclick="acceptFriend(<?= $u['id'] ?>, this)">✓ <?= t('social_accept') ?></button>

          <?php elseif ($fs === 'accepted'): ?>
            <button class="uc-btn uc-friends" onclick="removeFriend(<?= $u['id'] ?>, this)">✓ <?= t('social_friends') ?></button>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
// Búsqueda en tiempo real sin recargar
document.getElementById('search-input').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.user-card').forEach(card => {
        card.style.display = card.dataset.name.includes(q) ? '' : 'none';
    });
});
// Si hay más de 1 char, también hacer submit para buscar en servidor
let debounce;
document.getElementById('search-input').addEventListener('input', function() {
    clearTimeout(debounce);
    if (this.value.length > 1 || this.value.length === 0) {
        debounce = setTimeout(() => this.closest('form').submit(), 500);
    }
});

async function doFriendAction(uid, action, btn, successClass, successText) {
    btn.disabled = true;
    const form = new FormData();
    form.append('action', action);
    form.append('uid', uid);
    try {
        const r = await fetch('friends_ajax.php', { method: 'POST', body: form });
        const d = await r.json();
        if (d.ok) {
            btn.className = 'uc-btn uc-pending';
            btn.textContent = successText;
            btn.disabled = true;
        } else {
            btn.disabled = false;
        }
    } catch(e) { btn.disabled = false; }
}

function addFriend(uid, btn) {
    doFriendAction(uid, 'send', btn, 'uc-pending', '⏳ <?= t('social_pending') ?>');
}
function acceptFriend(uid, btn) {
    doFriendAction(uid, 'accept', btn, 'uc-friends', '✓ <?= t('social_friends') ?>');
}
function removeFriend(uid, btn) {
    if (!confirm('<?= t('social_remove') ?>?')) return;
    doFriendAction(uid, 'remove', btn, 'uc-add', '➕ <?= t('social_add') ?>');
}
</script>
</body>
</html>
