<?php
require_once 'admin_guard.php';
requireAdmin();
$adminPage = 'users';
$pageTitle = 'Usuarios';
$pdo = getDB();
$msg = '';

// ── AÑADIR is_banned si no existe ──
try {
    $pdo->query("SELECT is_banned FROM users LIMIT 1");
} catch (PDOException $e) {
    $pdo->exec("ALTER TABLE users ADD COLUMN is_banned TINYINT(1) NOT NULL DEFAULT 0");
}

// ── ACCIONES POST ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $uid    = (int)($_POST['user_id'] ?? 0);

    if ($uid && $uid > 0) {
        // Comprobar que no se edita a sí mismo en acciones destructivas
        $selfId = (int)adminUser()['id'];

        switch ($action) {
            case 'ban':
                $pdo->prepare("UPDATE users SET is_banned=1 WHERE id=?")->execute([$uid]);
                $msg = ['ok', 'Usuario baneado correctamente.'];
                break;

            case 'unban':
                $pdo->prepare("UPDATE users SET is_banned=0 WHERE id=?")->execute([$uid]);
                $msg = ['ok', 'Usuario desbaneado.'];
                break;

            case 'delete':
                if ($uid === $selfId) { $msg = ['err', 'No puedes eliminarte a ti mismo.']; break; }
                $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
                $msg = ['ok', 'Usuario eliminado.'];
                break;

            case 'set_score':
                $newScore = max(0, (int)($_POST['score'] ?? 0));
                $pdo->prepare("UPDATE users SET total_score=? WHERE id=?")->execute([$newScore, $uid]);
                $msg = ['ok', 'Puntuación actualizada.'];
                break;

            case 'add_score':
                $delta = (int)($_POST['delta'] ?? 0);
                $pdo->prepare("UPDATE users SET total_score=GREATEST(0,total_score+?) WHERE id=?")->execute([$delta, $uid]);
                $msg = ['ok', "Puntuación ajustada en {$delta} pts."];
                break;

            case 'reset_pass':
                $newPass  = bin2hex(random_bytes(5)); // contraseña temporal de 10 chars
                $newHash  = password_hash($newPass, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$newHash, $uid]);
                $msg = ['ok', "Contraseña reseteada. Nueva contraseña temporal: <strong>{$newPass}</strong>"];
                break;

            case 'save_user':
                $newUser  = trim($_POST['username'] ?? '');
                $newEmail = trim($_POST['email']    ?? '');
                if ($newUser && $newEmail) {
                    // Comprobar duplicados excluyendo al propio usuario
                    $chk = $pdo->prepare("SELECT id FROM users WHERE (username=? OR email=?) AND id!=?");
                    $chk->execute([$newUser, $newEmail, $uid]);
                    if ($chk->fetch()) {
                        $msg = ['err', 'Ese username o email ya existe.'];
                    } else {
                        $pdo->prepare("UPDATE users SET username=?, email=? WHERE id=?")->execute([$newUser, $newEmail, $uid]);
                        $msg = ['ok', 'Datos actualizados.'];
                    }
                }
                break;
        }
    }
}

// ── BÚSQUEDA ──
$search = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? 'all'; // all | banned | active

$where  = [];
$params = [];
if ($search) {
    $where[]  = "(username LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filter === 'banned') { $where[] = "is_banned=1"; }
if ($filter === 'active') { $where[] = "is_banned=0"; }

$sql = "SELECT u.*, (SELECT COUNT(*) FROM solves WHERE user_id=u.id) AS solves_count
        FROM users u" . ($where ? " WHERE " . implode(' AND ', $where) : "") .
       " ORDER BY u.total_score DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Para el modal de detalle de usuario
$detailId = isset($_GET['detail']) ? (int)$_GET['detail'] : 0;
$detailUser = null;
$detailSolves = [];
if ($detailId) {
    $ds = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $ds->execute([$detailId]);
    $detailUser = $ds->fetch();
    $dsolves = $pdo->prepare("SELECT c.name, c.difficulty, c.points, s.solved_at FROM solves s JOIN challenges c ON s.challenge_id=c.id WHERE s.user_id=? ORDER BY s.solved_at DESC");
    $dsolves->execute([$detailId]);
    $detailSolves = $dsolves->fetchAll();
}

include 'admin_layout.php';
?>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg[0] ?>"><?= $msg[1] ?></div>
<?php endif; ?>

<!-- Filtros y búsqueda -->
<div class="section-hd">
  <h2>👤 Gestión de usuarios (<?= count($users) ?>)</h2>
  <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
    <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <div class="search-bar">
        <input type="text" name="q" placeholder="Buscar usuario o email..." value="<?= htmlspecialchars($search) ?>"/>
      </div>
      <select name="filter" onchange="this.form.submit()" style="background:var(--surface);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:11px;padding:9px 12px;outline:none;">
        <option value="all"    <?= $filter==='all'   ?'selected':'' ?>>Todos</option>
        <option value="active" <?= $filter==='active'?'selected':'' ?>>Activos</option>
        <option value="banned" <?= $filter==='banned'?'selected':'' ?>>Baneados</option>
      </select>
    </form>
  </div>
</div>

<div class="admin-table-wrap">
  <table>
    <thead>
      <tr>
        <th>Usuario</th>
        <th>Email</th>
        <th>Score</th>
        <th>Solves</th>
        <th>País</th>
        <th>IP</th>
        <th>Estado</th>
        <th>Registro</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach($users as $u):
      $isSelf = ($u['id'] == adminUser()['id']);
    ?>
      <tr>
        <td>
          <span style="margin-right:6px"><?= htmlspecialchars($u['avatar']) ?></span>
          <strong style="color:#fff"><?= htmlspecialchars($u['username']) ?></strong>
          <?php if($isSelf): ?><span class="badge badge-admin" style="margin-left:6px">TÚ</span><?php endif; ?>
        </td>
        <td style="color:var(--dim);font-size:11px"><?= htmlspecialchars($u['email']) ?></td>
        <td style="color:var(--green);font-family:var(--display)"><?= number_format($u['total_score']) ?></td>
        <td style="color:var(--dim)"><?= $u['solves_count'] ?></td>
        <td>
          <?php
            $flag = '';
            if(!empty($u['country_code']) && $u['country_code'] !== '--' && $u['country_code'] !== '??') {
              // Convertir código ISO a emoji bandera
              $chars = array_map(fn($ch) => mb_chr(ord($ch) + 127397), str_split(strtoupper($u['country_code'])));
              $flag = implode('', $chars);
            }
          ?>
          <span title="<?= htmlspecialchars($u['register_country'] ?? '') ?>">
            <?= $flag ?> <span style="font-size:10px;color:var(--dim)"><?= htmlspecialchars($u['country_code'] ?? '—') ?></span>
          </span>
          <?php if(!empty($u['register_city'])): ?>
            <div style="font-size:9px;color:var(--dim)"><?= htmlspecialchars($u['register_city']) ?></div>
          <?php endif; ?>
        </td>
        <td style="font-size:10px;color:var(--dim);font-family:var(--mono)">
          <?= htmlspecialchars($u['register_ip'] ?? '—') ?>
        </td>
        <td>
          <?php if($u['is_banned']): ?>
            <span class="badge badge-red">BANEADO</span>
          <?php else: ?>
            <span class="badge badge-green">ACTIVO</span>
          <?php endif; ?>
        </td>
        <td style="color:var(--dim);font-size:10px"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
        <td>
          <div style="display:flex;gap:4px;flex-wrap:wrap">
            <!-- Ver detalle -->
            <a href="?detail=<?= $u['id'] ?><?= $search?"&q=$search":'' ?>" class="btn-admin btn-dim" style="font-size:8px;padding:5px 10px">👁 Ver</a>

            <!-- Edit inline -->
            <button class="btn-admin btn-cyan" style="font-size:8px;padding:5px 10px" onclick="toggleEdit(<?= $u['id'] ?>)">✏ Editar</button>

            <!-- Ban / Unban -->
            <?php if($u['is_banned']): ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="unban"/>
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
                <button class="btn-admin btn-green" style="font-size:8px;padding:5px 10px">✓ Desbanear</button>
              </form>
            <?php elseif(!$isSelf): ?>
              <form method="POST" style="display:inline" onsubmit="return confirm('¿Banear a <?= htmlspecialchars($u['username']) ?>?')">
                <input type="hidden" name="action" value="ban"/>
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
                <button class="btn-admin btn-red" style="font-size:8px;padding:5px 10px">🚫 Banear</button>
              </form>
            <?php endif; ?>

            <!-- Reset password -->
            <form method="POST" style="display:inline" onsubmit="return confirm('¿Resetear contraseña de <?= htmlspecialchars($u['username']) ?>?')">
              <input type="hidden" name="action" value="reset_pass"/>
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
              <button class="btn-admin btn-dim" style="font-size:8px;padding:5px 10px">🔑 Reset pw</button>
            </form>

            <!-- Eliminar -->
            <?php if(!$isSelf): ?>
              <form method="POST" style="display:inline" onsubmit="return confirm('¿ELIMINAR permanentemente a <?= htmlspecialchars($u['username']) ?>? Esta acción no se puede deshacer.')">
                <input type="hidden" name="action" value="delete"/>
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
                <button class="btn-admin btn-red" style="font-size:8px;padding:5px 10px">🗑 Eliminar</button>
              </form>
            <?php endif; ?>
          </div>

          <!-- Fila de edición inline (oculta por defecto) -->
          <div id="edit-<?= $u['id'] ?>" style="display:none;margin-top:10px;padding:14px;background:var(--bg);border:1px solid var(--border)">
            <div style="display:grid;grid-template-columns:1fr 1fr auto auto;gap:8px;align-items:end;flex-wrap:wrap">
              <form method="POST" style="display:contents">
                <input type="hidden" name="action" value="save_user"/>
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
                <div class="field">
                  <label>Username</label>
                  <input type="text" name="username" value="<?= htmlspecialchars($u['username']) ?>"/>
                </div>
                <div class="field">
                  <label>Email</label>
                  <input type="email" name="email" value="<?= htmlspecialchars($u['email']) ?>"/>
                </div>
                <button class="btn-admin btn-green" style="align-self:end">Guardar</button>
              </form>
              <form method="POST" style="display:contents">
                <input type="hidden" name="action" value="set_score"/>
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
                <div class="field">
                  <label>Score exacto</label>
                  <input type="number" name="score" value="<?= $u['total_score'] ?>" min="0"/>
                </div>
                <button class="btn-admin btn-cyan" style="align-self:end">Set Score</button>
              </form>
              <form method="POST" style="display:contents">
                <input type="hidden" name="action" value="add_score"/>
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
                <div class="field">
                  <label>Sumar/restar pts</label>
                  <input type="number" name="delta" value="0" placeholder="-100 o +100"/>
                </div>
                <button class="btn-admin btn-dim" style="align-self:end">Aplicar</button>
              </form>
            </div>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- MODAL DETALLE USUARIO -->
<?php if ($detailUser): ?>
<div style="position:fixed;inset:0;z-index:500;background:rgba(0,0,0,.85);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:16px">
  <div style="background:var(--surface);border:1px solid var(--border);max-width:600px;width:100%;max-height:80vh;overflow-y:auto;padding:28px;position:relative">
    <a href="users.php<?= $search?"?q=$search":'' ?>" style="position:absolute;top:14px;right:14px;color:var(--dim);text-decoration:none;font-size:20px">✕</a>
    <div style="font-size:48px;text-align:center;margin-bottom:8px"><?= htmlspecialchars($detailUser['avatar']) ?></div>
    <div style="font-family:var(--title);font-size:32px;color:#fff;text-align:center;margin-bottom:4px"><?= htmlspecialchars($detailUser['username']) ?></div>
    <div style="font-size:11px;color:var(--dim);text-align:center;margin-bottom:20px"><?= htmlspecialchars($detailUser['email']) ?></div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:20px;text-align:center">
      <div style="border:1px solid var(--border);padding:12px">
        <div style="font-family:var(--title);font-size:28px;color:var(--green)"><?= number_format($detailUser['total_score']) ?></div>
        <div style="font-size:9px;color:var(--dim);letter-spacing:2px">PUNTOS</div>
      </div>
      <div style="border:1px solid var(--border);padding:12px">
        <div style="font-family:var(--title);font-size:28px;color:var(--cyan)"><?= count($detailSolves) ?></div>
        <div style="font-size:9px;color:var(--dim);letter-spacing:2px">SOLVES</div>
      </div>
      <div style="border:1px solid var(--border);padding:12px">
        <div style="font-family:var(--title);font-size:28px;color:var(--dim)"><?= $detailUser['is_banned'] ? '🚫' : '✓' ?></div>
        <div style="font-size:9px;color:var(--dim);letter-spacing:2px">ESTADO</div>
      </div>
    </div>
    <div style="font-family:var(--display);font-size:9px;letter-spacing:3px;color:var(--dim);text-transform:uppercase;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid var(--border)">Labs resueltos</div>
    <?php if(empty($detailSolves)): ?>
      <div style="color:var(--dim);font-size:11px;text-align:center;padding:20px">Sin solves todavía</div>
    <?php else: ?>
      <?php foreach($detailSolves as $sv): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border);font-size:11px">
          <span style="color:#fff"><?= htmlspecialchars($sv['name']) ?></span>
          <div style="display:flex;gap:12px;align-items:center">
            <span class="badge" style="color:<?= diffColor($sv['difficulty']) ?>;border-color:<?= diffColor($sv['difficulty']) ?>40"><?= diffLabel($sv['difficulty']) ?></span>
            <span style="color:var(--green)">+<?= $sv['points'] ?></span>
            <span style="color:var(--dim);font-size:10px"><?= date('d/m/Y', strtotime($sv['solved_at'])) ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<script>
function toggleEdit(id) {
    const el = document.getElementById('edit-' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
// Auto-abrir edit si viene en la URL
<?php if(isset($_GET['edit'])): ?>
toggleEdit(<?= (int)$_GET['edit'] ?>);
<?php endif; ?>
</script>

</div></body></html>
