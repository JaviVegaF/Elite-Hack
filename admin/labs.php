<?php
require_once 'admin_guard.php';
requireAdmin();
$adminPage = 'labs';
$pageTitle = 'Labs';
$pdo = getDB();
$msg = '';

// ── ACCIONES POST ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $lid    = (int)($_POST['lab_id'] ?? 0);

    switch ($action) {
        case 'toggle':
            if ($lid) {
                $cur = $pdo->prepare("SELECT is_active FROM challenges WHERE id=?");
                $cur->execute([$lid]);
                $isActive = (int)$cur->fetchColumn();
                $pdo->prepare("UPDATE challenges SET is_active=? WHERE id=?")->execute([1-$isActive, $lid]);
                $msg = ['ok', $isActive ? 'Lab desactivado.' : 'Lab activado.'];
            }
            break;

        case 'delete':
            if ($lid) {
                // Primero borrar solves y submissions relacionados
                $pdo->prepare("DELETE FROM solves WHERE challenge_id=?")->execute([$lid]);
                $pdo->prepare("DELETE FROM flag_submissions WHERE challenge_id=?")->execute([$lid]);
                $pdo->prepare("DELETE FROM challenges WHERE id=?")->execute([$lid]);
                $msg = ['ok', 'Lab eliminado permanentemente.'];
            }
            break;

        case 'set_url':
            if ($lid) {
                $url = trim($_POST['download_url'] ?? '');
                $pdo->prepare("UPDATE challenges SET download_url=? WHERE id=?")->execute([$url ?: null, $lid]);
                $msg = ['ok', 'URL de descarga actualizada.'];
            }
            break;
    }
}

// Añadir columna download_url si no existe
try {
    $pdo->query("SELECT download_url FROM challenges LIMIT 1");
} catch (PDOException $e) {
    $pdo->exec("ALTER TABLE challenges ADD COLUMN download_url VARCHAR(500) NULL");
}

// ── FILTROS ──
$search     = trim($_GET['q']      ?? '');
$diffFilter = $_GET['diff']        ?? 'all';
$catFilter  = $_GET['cat']         ?? 'all';
$statusFilter = $_GET['status']    ?? 'all';

$where  = [];
$params = [];
if ($search) {
    $where[]  = "(name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($diffFilter !== 'all') { $where[] = "difficulty=?"; $params[] = $diffFilter; }
if ($catFilter  !== 'all') { $where[] = "category=?";   $params[] = $catFilter; }
if ($statusFilter === 'active')   { $where[] = "is_active=1"; }
if ($statusFilter === 'inactive') { $where[] = "is_active=0"; }

$sql = "SELECT c.*,
        (SELECT COUNT(*) FROM solves WHERE challenge_id=c.id) AS solve_count
        FROM challenges c" .
       ($where ? " WHERE " . implode(' AND ', $where) : "") .
       " ORDER BY FIELD(difficulty,'easy','medium','hard','pesadilla'), points ASC, name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$labs = $stmt->fetchAll();

// Categorías disponibles para filtro
$cats = $pdo->query("SELECT DISTINCT category FROM challenges ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

include 'admin_layout.php';
?>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg[0] ?>"><?= $msg[1] ?></div>
<?php endif; ?>

<!-- Cabecera y filtros -->
<div class="section-hd">
  <h2>⚡ Labs & Challenges (<?= count($labs) ?>)</h2>
  <div style="display:flex;gap:8px;align-items:center">
    <a href="export_csv.php?type=labs" class="btn-admin btn-dim" title="Exportar todos los labs a CSV">⬇ Exportar CSV</a>
    <a href="lab_edit.php" class="btn-admin btn-green">+ Nuevo Lab</a>
  </div>
</div>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px">
  <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <div class="search-bar">
      <input type="text" name="q" placeholder="Buscar lab..." value="<?= htmlspecialchars($search) ?>"/>
    </div>
    <select name="diff" onchange="this.form.submit()" style="background:var(--surface);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:11px;padding:9px 12px;outline:none;">
      <option value="all">Todas las dif.</option>
      <option value="easy"      <?= $diffFilter==='easy'      ?'selected':'' ?>>Fácil</option>
      <option value="medium"    <?= $diffFilter==='medium'    ?'selected':'' ?>>Medio</option>
      <option value="hard"      <?= $diffFilter==='hard'      ?'selected':'' ?>>Difícil</option>
      <option value="pesadilla" <?= $diffFilter==='pesadilla' ?'selected':'' ?>>Pesadilla</option>
    </select>
    <select name="cat" onchange="this.form.submit()" style="background:var(--surface);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:11px;padding:9px 12px;outline:none;">
      <option value="all">Todas las cat.</option>
      <?php foreach($cats as $cat): ?>
        <option value="<?= $cat ?>" <?= $catFilter===$cat?'selected':'' ?>><?= strtoupper($cat) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" onchange="this.form.submit()" style="background:var(--surface);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:11px;padding:9px 12px;outline:none;">
      <option value="all"      <?= $statusFilter==='all'     ?'selected':'' ?>>Todos</option>
      <option value="active"   <?= $statusFilter==='active'  ?'selected':'' ?>>Activos</option>
      <option value="inactive" <?= $statusFilter==='inactive'?'selected':'' ?>>Inactivos</option>
    </select>
  </form>
</div>

<div class="admin-table-wrap">
  <table>
    <thead>
      <tr>
        <th>Nombre</th>
        <th>Dif.</th>
        <th>Cat.</th>
        <th>Pts</th>
        <th>Solves</th>
        <th>Descarga</th>
        <th>Estado</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach($labs as $lab): ?>
      <tr>
        <td>
          <strong style="color:#fff"><?= htmlspecialchars($lab['name']) ?></strong>
          <div style="font-size:9px;color:var(--dim);margin-top:2px;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
            <?= htmlspecialchars(substr($lab['description'] ?? '', 0, 60)) ?>...
          </div>
        </td>
        <td>
          <span class="badge" style="color:<?= diffColor($lab['difficulty']) ?>;border-color:<?= diffColor($lab['difficulty']) ?>40">
            <?= diffLabel($lab['difficulty']) ?>
          </span>
        </td>
        <td style="color:var(--dim);font-size:10px;text-transform:uppercase"><?= htmlspecialchars($lab['category']) ?></td>
        <td style="color:var(--green);font-family:var(--display)"><?= $lab['points'] ?></td>
        <td style="color:var(--yellow);font-family:var(--display)"><?= $lab['solve_count'] ?></td>
        <td>
          <?php if($lab['download_url']): ?>
            <a href="<?= htmlspecialchars($lab['download_url']) ?>" target="_blank" style="color:var(--cyan);font-size:10px">✓ Link</a>
          <?php else: ?>
            <span style="color:var(--dim);font-size:10px">—</span>
          <?php endif; ?>
        </td>
        <td>
          <form method="POST" style="display:inline">
            <input type="hidden" name="action" value="toggle"/>
            <input type="hidden" name="lab_id" value="<?= $lab['id'] ?>"/>
            <button class="btn-admin <?= $lab['is_active'] ? 'btn-green' : 'btn-dim' ?>" style="font-size:8px;padding:4px 10px">
              <?= $lab['is_active'] ? '● ON' : '○ OFF' ?>
            </button>
          </form>
        </td>
        <td>
          <div style="display:flex;gap:4px;flex-wrap:wrap">
            <a href="lab_edit.php?id=<?= $lab['id'] ?>" class="btn-admin btn-cyan" style="font-size:8px;padding:5px 10px">✏ Editar</a>
            <button class="btn-admin btn-dim" style="font-size:8px;padding:5px 10px" onclick="toggleUrl(<?= $lab['id'] ?>)">🔗 URL</button>
            <form method="POST" style="display:inline" onsubmit="return confirm('¿Eliminar «<?= htmlspecialchars($lab['name']) ?>»? Se borrarán todos sus solves.')">
              <input type="hidden" name="action" value="delete"/>
              <input type="hidden" name="lab_id" value="<?= $lab['id'] ?>"/>
              <button class="btn-admin btn-red" style="font-size:8px;padding:5px 10px">🗑</button>
            </form>
          </div>

          <!-- URL inline editor -->
          <div id="url-<?= $lab['id'] ?>" style="display:none;margin-top:8px">
            <form method="POST" style="display:flex;gap:6px;align-items:center">
              <input type="hidden" name="action" value="set_url"/>
              <input type="hidden" name="lab_id" value="<?= $lab['id'] ?>"/>
              <input type="text" name="download_url"
                     value="<?= htmlspecialchars($lab['download_url'] ?? '') ?>"
                     placeholder="https://mega.nz/..."
                     style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:10px;padding:6px 10px;outline:none;flex:1;min-width:180px"/>
              <button class="btn-admin btn-green" style="font-size:8px;padding:6px 12px">Guardar</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
function toggleUrl(id) {
    const el = document.getElementById('url-' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
// Cierra dropdown exportar al hacer clic fuera
document.addEventListener('click', function(e) {
  document.querySelectorAll('.admin-export-menu.open').forEach(function(m) {
    if (!m.contains(e.target)) m.classList.remove('open');
  });
});
</script>

</div></body></html>
