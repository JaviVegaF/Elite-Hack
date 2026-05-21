<?php
require_once 'admin_guard.php';
requireAdmin();
$adminPage = 'labs';
$pdo = getDB();

$labId   = isset($_GET['id']) && $_GET['id'] !== 'new' ? (int)$_GET['id'] : 0;
$isNew   = !$labId;
$pageTitle = $isNew ? 'Nuevo Lab' : 'Editar Lab';
$msg     = '';
$lab     = [
    'name'         => '',
    'description'  => '',
    'difficulty'   => 'easy',
    'category'     => 'web',
    'points'       => 100,
    'flag'         => '',
    'author'       => '',
    'download_url' => '',
    'is_active'    => 1,
];

// Cargar lab existente
if (!$isNew) {
    $s = $pdo->prepare("SELECT * FROM challenges WHERE id=?");
    $s->execute([$labId]);
    $existing = $s->fetch();
    if (!$existing) { header('Location: labs.php'); exit; }
    $lab = array_merge($lab, $existing);
}

// ── GUARDAR ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'name'         => trim($_POST['name']        ?? ''),
        'description'  => trim($_POST['description'] ?? ''),
        'difficulty'   => $_POST['difficulty']        ?? 'easy',
        'category'     => strtolower(trim($_POST['category'] ?? 'web')),
        'points'       => max(1, (int)($_POST['points'] ?? 100)),
        'flag'         => trim($_POST['flag']         ?? ''),
        'author'       => trim($_POST['author']       ?? ''),
        'download_url' => trim($_POST['download_url'] ?? '') ?: null,
        'is_active'    => isset($_POST['is_active']) ? 1 : 0,
    ];

    if (!$data['name'] || !$data['flag']) {
        $msg = ['err', 'El nombre y la flag son obligatorios.'];
    } elseif (!in_array($data['difficulty'], ['easy','medium','hard','pesadilla'])) {
        $msg = ['err', 'Dificultad no válida.'];
    } else {
        try {
            if ($isNew) {
                $sql = "INSERT INTO challenges (name,description,difficulty,category,points,flag,author,download_url,is_active) VALUES (?,?,?,?,?,?,?,?,?)";
                $pdo->prepare($sql)->execute(array_values($data));
                $newId = $pdo->lastInsertId();
                header("Location: lab_edit.php?id={$newId}&saved=1");
                exit;
            } else {
                $sql = "UPDATE challenges SET name=?,description=?,difficulty=?,category=?,points=?,flag=?,author=?,download_url=?,is_active=? WHERE id=?";
                $pdo->prepare($sql)->execute([...array_values($data), $labId]);
                $msg = ['ok', '✓ Lab guardado correctamente.'];
                // Recargar
                $s = $pdo->prepare("SELECT * FROM challenges WHERE id=?");
                $s->execute([$labId]);
                $lab = array_merge($lab, $s->fetch());
            }
        } catch (PDOException $e) {
            $msg = ['err', 'Error al guardar: ' . $e->getMessage()];
        }
    }
}

if (isset($_GET['saved'])) $msg = ['ok', '✓ Lab creado correctamente.'];

// Stats del lab (solo en edición)
$solveCount = 0;
$solvers    = [];
if (!$isNew) {
    $solveCount = $pdo->prepare("SELECT COUNT(*) FROM solves WHERE challenge_id=?")->execute([$labId]) ? 0 : 0;
    $sc = $pdo->prepare("SELECT COUNT(*) FROM solves WHERE challenge_id=?");
    $sc->execute([$labId]);
    $solveCount = (int)$sc->fetchColumn();

    $sv = $pdo->prepare("SELECT u.username, u.avatar, s.solved_at FROM solves s JOIN users u ON s.user_id=u.id WHERE s.challenge_id=? ORDER BY s.solved_at ASC LIMIT 20");
    $sv->execute([$labId]);
    $solvers = $sv->fetchAll();
}

include 'admin_layout.php';
?>

<div style="display:flex;align-items:center;gap:16px;margin-bottom:24px">
  <a href="labs.php" class="btn-admin btn-dim">← Volver</a>
  <h1 style="font-family:var(--title);font-size:clamp(28px,5vw,48px);color:#fff;letter-spacing:2px">
    <?= $isNew ? 'NUEVO LAB' : 'EDITAR LAB' ?>
  </h1>
</div>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg[0] ?>"><?= $msg[1] ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:<?= $isNew?'1fr':'1fr 280px':''?>;gap:24px;align-items:start">

  <!-- FORMULARIO -->
  <form method="POST" class="admin-form">
    <div class="form-grid">

      <div class="field form-full">
        <label>Nombre del Lab *</label>
        <input type="text" name="name" value="<?= htmlspecialchars($lab['name']) ?>" placeholder="Ej: Web Fuzzing" required/>
      </div>

      <div class="field form-full">
        <label>Descripción</label>
        <textarea name="description" placeholder="Descripción del reto que verán los usuarios..."><?= htmlspecialchars($lab['description']) ?></textarea>
      </div>

      <div class="field">
        <label>Dificultad *</label>
        <select name="difficulty">
          <?php foreach(['easy'=>'Fácil','medium'=>'Medio','hard'=>'Difícil','pesadilla'=>'Pesadilla'] as $val=>$lbl): ?>
            <option value="<?= $val ?>" <?= $lab['difficulty']===$val?'selected':'' ?>
              style="color:<?= diffColor($val) ?>"><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label>Categoría</label>
        <input type="text" name="category" value="<?= htmlspecialchars($lab['category']) ?>" placeholder="web, pwn, crypto, forensics..."/>
      </div>

      <div class="field">
        <label>Puntos *</label>
        <input type="number" name="points" value="<?= $lab['points'] ?>" min="1" max="10000"/>
      </div>

      <div class="field">
        <label>Autor</label>
        <input type="text" name="author" value="<?= htmlspecialchars($lab['author']) ?>" placeholder="admin"/>
      </div>

      <div class="field form-full">
        <label>Flag * (la que deben encontrar los usuarios)</label>
        <input type="text" name="flag" value="<?= htmlspecialchars($lab['flag']) ?>" placeholder="CTF{tu_flag_aqui}" style="font-family:var(--mono);color:var(--green)"/>
      </div>

      <div class="field form-full">
        <label>URL de descarga (Mega, Drive, etc.)</label>
        <input type="url" name="download_url" value="<?= htmlspecialchars($lab['download_url'] ?? '') ?>" placeholder="https://mega.nz/..."/>
      </div>

      <div class="field form-full" style="flex-direction:row;align-items:center;gap:12px">
        <input type="checkbox" name="is_active" id="is_active" <?= $lab['is_active']?'checked':'' ?> style="width:16px;height:16px;accent-color:var(--green)"/>
        <label for="is_active" style="text-transform:none;letter-spacing:0;font-size:12px;color:var(--text);cursor:pointer">Lab activo (visible para los usuarios)</label>
      </div>

      <div class="form-full" style="display:flex;gap:10px;padding-top:8px">
        <button type="submit" class="btn-admin btn-green" style="font-size:11px;padding:12px 28px">
          <?= $isNew ? '+ Crear Lab' : '✓ Guardar cambios' ?>
        </button>
        <a href="labs.php" class="btn-admin btn-dim" style="font-size:11px;padding:12px 20px">Cancelar</a>
      </div>
    </div>
  </form>

  <!-- SIDEBAR (solo en edición) -->
  <?php if (!$isNew): ?>
  <div style="display:flex;flex-direction:column;gap:16px">

    <!-- Stats del lab -->
    <div style="border:1px solid var(--border);background:var(--surface);padding:20px">
      <div style="font-family:var(--display);font-size:9px;letter-spacing:3px;color:var(--dim);text-transform:uppercase;margin-bottom:14px;padding-bottom:8px;border-bottom:1px solid var(--border)">
        Estadísticas del Lab
      </div>
      <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:11px">
        <span style="color:var(--dim)">Solves</span>
        <span style="color:var(--green);font-family:var(--display)"><?= $solveCount ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:11px">
        <span style="color:var(--dim)">ID</span>
        <span style="color:var(--dim)">#<?= $labId ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:8px 0;font-size:11px">
        <span style="color:var(--dim)">Dificultad</span>
        <span style="color:<?= diffColor($lab['difficulty']) ?>"><?= diffLabel($lab['difficulty']) ?></span>
      </div>
    </div>

    <!-- Quién lo ha resuelto -->
    <?php if ($solvers): ?>
    <div style="border:1px solid var(--border);background:var(--surface);padding:20px">
      <div style="font-family:var(--display);font-size:9px;letter-spacing:3px;color:var(--dim);text-transform:uppercase;margin-bottom:14px;padding-bottom:8px;border-bottom:1px solid var(--border)">
        Resuelto por
      </div>
      <?php foreach($solvers as $i => $sv): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:11px">
          <span>
            <?php if($i===0): ?><span style="margin-right:6px">🥇</span><?php else: ?><span style="color:var(--dim);margin-right:6px;font-size:10px"><?= $i+1 ?>.</span><?php endif; ?>
            <?= htmlspecialchars($sv['avatar']) ?> <?= htmlspecialchars($sv['username']) ?>
          </span>
          <span style="color:var(--dim);font-size:10px"><?= date('d/m/Y', strtotime($sv['solved_at'])) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Peligro: eliminar lab -->
    <div style="border:1px solid rgba(255,45,90,.3);background:rgba(255,45,90,.04);padding:20px">
      <div style="font-size:9px;letter-spacing:3px;color:var(--red);text-transform:uppercase;margin-bottom:10px">Zona de peligro</div>
      <div style="font-size:10px;color:var(--dim);margin-bottom:12px;line-height:1.6">Eliminar este lab borrará también todos sus solves y submissions.</div>
      <form method="POST" action="labs.php" onsubmit="return confirm('¿Eliminar este lab? Esta acción es permanente.')">
        <input type="hidden" name="action" value="delete"/>
        <input type="hidden" name="lab_id" value="<?= $labId ?>"/>
        <button class="btn-admin btn-red" style="width:100%">🗑 Eliminar Lab</button>
      </form>
    </div>

  </div>
  <?php endif; ?>

</div>

</div></body></html>
