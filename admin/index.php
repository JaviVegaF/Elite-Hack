<?php
require_once 'admin_guard.php';
requireAdmin();
$adminPage = 'dashboard';
$pageTitle = 'Dashboard';
$pdo = getDB();

// ── Estadísticas principales ──
$stats = [
    'users'          => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'users_week'     => $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(),INTERVAL 7 DAY)")->fetchColumn(),
    'labs_active'    => $pdo->query("SELECT COUNT(*) FROM challenges WHERE is_active=1")->fetchColumn(),
    'labs_total'     => $pdo->query("SELECT COUNT(*) FROM challenges")->fetchColumn(),
    'solves_total'   => $pdo->query("SELECT COUNT(*) FROM solves")->fetchColumn(),
    'solves_today'   => $pdo->query("SELECT COUNT(*) FROM solves WHERE DATE(solved_at)=CURDATE()")->fetchColumn(),
    'flags_today'    => $pdo->query("SELECT COUNT(*) FROM flag_submissions WHERE DATE(submitted_at)=CURDATE()")->fetchColumn(),
    'flags_wrong'    => $pdo->query("SELECT COUNT(*) FROM flag_submissions WHERE DATE(submitted_at)=CURDATE() AND is_correct=0")->fetchColumn(),
    'acad_done'      => $pdo->query("SELECT COUNT(*) FROM academy_theory_progress WHERE completed=1")->fetchColumn(),
    'exams_passed'   => $pdo->query("SELECT COUNT(*) FROM academy_exam_attempts WHERE passed=1")->fetchColumn(),
    'banned'         => $pdo->query("SELECT COUNT(*) FROM users WHERE is_banned=1")->fetchColumn(),
    'score_total'    => $pdo->query("SELECT SUM(total_score) FROM users")->fetchColumn() ?? 0,
];


// ── Estadísticas por país ──
$byCountry = $pdo->query("
    SELECT register_country, country_code,
           COUNT(*) AS total,
           SUM(total_score) AS score_sum
    FROM users
    WHERE register_country IS NOT NULL
      AND register_country NOT IN ('Unknown','Local','')
    GROUP BY country_code, register_country
    ORDER BY total DESC
    LIMIT 15
")->fetchAll();

// ── Registros por día (última semana) ──
$regByDay = $pdo->query("
    SELECT DATE(created_at) AS day, COUNT(*) AS cnt
    FROM users
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY day ASC
")->fetchAll();

// ── Tabla: más resueltos ──
$mostSolved = $pdo->query("
    SELECT c.name, c.difficulty, c.points, COUNT(s.id) AS cnt
    FROM challenges c LEFT JOIN solves s ON s.challenge_id=c.id
    GROUP BY c.id ORDER BY cnt DESC LIMIT 8
")->fetchAll();

// ── Tabla: menos resueltos (activos) ──
$leastSolved = $pdo->query("
    SELECT c.name, c.difficulty, c.points, COUNT(s.id) AS cnt
    FROM challenges c LEFT JOIN solves s ON s.challenge_id=c.id
    WHERE c.is_active=1 GROUP BY c.id ORDER BY cnt ASC LIMIT 8
")->fetchAll();

// ── Actividad reciente ──
$recent = $pdo->query("
    SELECT u.username, u.avatar, c.name AS lab, c.difficulty,
           s.points_awarded, s.solved_at
    FROM solves s
    JOIN users u ON s.user_id=u.id
    JOIN challenges c ON s.challenge_id=c.id
    ORDER BY s.solved_at DESC LIMIT 15
")->fetchAll();

// ── Flags incorrectas recientes (posibles ataques) ──
$wrongFlags = $pdo->query("
    SELECT u.username, c.name AS lab, fs.submitted_flag, fs.submitted_at
    FROM flag_submissions fs
    JOIN users u ON fs.user_id=u.id
    JOIN challenges c ON fs.challenge_id=c.id
    WHERE fs.is_correct=0
    ORDER BY fs.submitted_at DESC LIMIT 10
")->fetchAll();

// ── Top usuarios ──
$topUsers = $pdo->query("
    SELECT username, avatar, total_score,
           (SELECT COUNT(*) FROM solves WHERE user_id=users.id) AS solves
    FROM users ORDER BY total_score DESC LIMIT 5
")->fetchAll();

include 'admin_layout.php';
?>

<!-- EXPORT BAR -->
<div class="section-hd" style="margin-bottom:28px;padding:14px 20px;border:1px solid var(--border);background:var(--surface)">
  <h2>📤 Exportar datos</h2>
  <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
    <a href="export_csv.php?type=stats"   class="btn-admin btn-dim"  title="Resumen general de estadísticas">⬇ Estadísticas</a>
    <a href="export_csv.php?type=users"   class="btn-admin btn-cyan" title="Todos los usuarios con puntos y solves">⬇ Usuarios</a>
    <a href="export_csv.php?type=ranking" class="btn-admin btn-green" title="Ranking completo sin baneados">⬇ Ranking</a>
    <a href="export_csv.php?type=labs"    class="btn-admin btn-dim"  title="Todos los labs con solves y flags">⬇ Labs</a>
    <a href="export_csv.php?type=solves"  class="btn-admin btn-dim"  title="Historial de resoluciones (máx 5000)">⬇ Solves</a>
    <a href="export_csv.php?type=flags"   class="btn-admin btn-dim"  title="Historial de flags enviadas (máx 5000)">⬇ Flags</a>
    <a href="export_csv.php?type=academy" class="btn-admin btn-dim"  title="Progreso de academy por usuario">⬇ Academy</a>
  </div>
</div>

<!-- STATS CARDS -->
<div class="stats-grid">
  <div class="stat-card" style="--sc:var(--cyan)">
    <div class="stat-val"><?= $stats['users'] ?></div>
    <div class="stat-lbl">Usuarios totales</div>
    <div class="stat-sub">+<span><?= $stats['users_week'] ?></span> esta semana</div>
  </div>
  <div class="stat-card" style="--sc:var(--green)">
    <div class="stat-val"><?= $stats['labs_active'] ?></div>
    <div class="stat-lbl">Labs activos</div>
    <div class="stat-sub"><span><?= $stats['labs_total'] ?></span> en total</div>
  </div>
  <div class="stat-card" style="--sc:var(--yellow)">
    <div class="stat-val"><?= $stats['solves_total'] ?></div>
    <div class="stat-lbl">Solves totales</div>
    <div class="stat-sub">+<span><?= $stats['solves_today'] ?></span> hoy</div>
  </div>
  <div class="stat-card" style="--sc:var(--admin)">
    <div class="stat-val"><?= $stats['flags_today'] ?></div>
    <div class="stat-lbl">Flags enviadas hoy</div>
    <div class="stat-sub"><span><?= $stats['flags_wrong'] ?></span> incorrectas</div>
  </div>
  <div class="stat-card" style="--sc:#a020f0">
    <div class="stat-val"><?= $stats['acad_done'] ?></div>
    <div class="stat-lbl">Módulos completados</div>
    <div class="stat-sub"><span><?= $stats['exams_passed'] ?></span> exámenes superados</div>
  </div>
  <div class="stat-card" style="--sc:var(--red)">
    <div class="stat-val"><?= $stats['banned'] ?></div>
    <div class="stat-lbl">Usuarios baneados</div>
    <div class="stat-sub">Total pts repartidos: <span><?= number_format($stats['score_total']) ?></span></div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:28px">

  <!-- Más resueltos -->
  <div>
    <div class="section-hd"><h2>🏆 Labs más resueltos</h2></div>
    <div class="admin-table-wrap">
      <table>
        <thead><tr><th>Lab</th><th>Dif.</th><th>Pts</th><th>Solves</th></tr></thead>
        <tbody>
        <?php foreach($mostSolved as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td><span class="badge" style="color:<?= diffColor($r['difficulty']) ?>;border-color:<?= diffColor($r['difficulty']) ?>40"><?= diffLabel($r['difficulty']) ?></span></td>
            <td style="color:var(--green)"><?= $r['points'] ?></td>
            <td style="color:var(--yellow);font-family:var(--display)"><?= $r['cnt'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Menos resueltos -->
  <div>
    <div class="section-hd"><h2>😴 Labs menos resueltos</h2></div>
    <div class="admin-table-wrap">
      <table>
        <thead><tr><th>Lab</th><th>Dif.</th><th>Pts</th><th>Solves</th></tr></thead>
        <tbody>
        <?php foreach($leastSolved as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td><span class="badge" style="color:<?= diffColor($r['difficulty']) ?>;border-color:<?= diffColor($r['difficulty']) ?>40"><?= diffLabel($r['difficulty']) ?></span></td>
            <td style="color:var(--green)"><?= $r['points'] ?></td>
            <td style="color:var(--red);font-family:var(--display)"><?= $r['cnt'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:28px">

  <!-- Top usuarios -->
  <div>
    <div class="section-hd"><h2>👤 Top usuarios</h2></div>
    <div class="admin-table-wrap">
      <table>
        <thead><tr><th>Usuario</th><th>Score</th><th>Solves</th></tr></thead>
        <tbody>
        <?php foreach($topUsers as $i => $u): ?>
          <tr>
            <td>
              <span style="margin-right:8px"><?= ['🥇','🥈','🥉','4.','5.'][$i] ?></span>
              <?= htmlspecialchars($u['avatar']) ?> <?= htmlspecialchars($u['username']) ?>
            </td>
            <td style="color:var(--green);font-family:var(--display)"><?= number_format($u['total_score']) ?></td>
            <td style="color:var(--dim)"><?= $u['solves'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Flags incorrectas recientes -->
  <div>
    <div class="section-hd"><h2>⚠️ Flags incorrectas recientes</h2></div>
    <div class="admin-table-wrap">
      <table>
        <thead><tr><th>Usuario</th><th>Lab</th><th>Flag enviada</th><th>Hora</th></tr></thead>
        <tbody>
        <?php foreach($wrongFlags as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['username']) ?></td>
            <td style="color:var(--dim)"><?= htmlspecialchars($r['lab']) ?></td>
            <td style="color:var(--red);font-size:10px;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($r['submitted_flag']) ?></td>
            <td style="color:var(--dim);font-size:10px"><?= date('H:i', strtotime($r['submitted_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>


<!-- ESTADÍSTICAS POR PAÍS -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:28px">

  <div>
    <div class="section-hd"><h2>🌍 Usuarios por país</h2></div>
    <?php if(empty($byCountry)): ?>
      <div style="color:var(--dim);font-size:11px;padding:20px;border:1px solid var(--border);text-align:center">
        Sin datos de geolocalización todavía.<br>
        <span style="font-size:10px">Se registrará en los nuevos registros.</span>
      </div>
    <?php else: ?>
    <div class="admin-table-wrap">
      <table>
        <thead><tr><th>#</th><th>País</th><th>Usuarios</th><th>Score total</th></tr></thead>
        <tbody>
        <?php
        $maxUsers = max(array_column($byCountry, 'total'));
        foreach($byCountry as $i => $row):
          $pct = round($row['total'] / $maxUsers * 100);
          $chars = [];
          if(!empty($row['country_code']) && strlen($row['country_code']) === 2) {
            $chars = array_map(fn($ch) => mb_chr(ord($ch) + 127397), str_split(strtoupper($row['country_code'])));
          }
          $flag = $chars ? implode('', $chars) : '🌐';
        ?>
          <tr>
            <td style="color:var(--dim);font-size:11px"><?= $i+1 ?></td>
            <td>
              <span style="margin-right:8px;font-size:18px"><?= $flag ?></span>
              <span style="color:#fff"><?= htmlspecialchars($row['register_country']) ?></span>
            </td>
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <div style="flex:1;background:var(--border);height:4px;border-radius:2px;min-width:60px">
                  <div style="width:<?= $pct ?>%;height:4px;border-radius:2px;background:var(--cyan)"></div>
                </div>
                <span style="color:var(--cyan);font-family:var(--display);font-size:13px;min-width:20px"><?= $row['total'] ?></span>
              </div>
            </td>
            <td style="color:var(--green)"><?= number_format($row['score_sum']) ?> pts</td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- Registros por día -->
  <div>
    <div class="section-hd"><h2>📅 Registros últimos 7 días</h2></div>
    <?php if(empty($regByDay)): ?>
      <div style="color:var(--dim);font-size:11px;padding:20px;border:1px solid var(--border);text-align:center">Sin registros esta semana.</div>
    <?php else: ?>
    <div style="border:1px solid var(--border);background:var(--surface);padding:20px">
      <?php
        $maxDay = max(array_column($regByDay, 'cnt'));
        foreach($regByDay as $day):
          $pct = $maxDay > 0 ? round($day['cnt'] / $maxDay * 100) : 0;
      ?>
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
          <div style="font-size:10px;color:var(--dim);min-width:70px"><?= date('D d/m', strtotime($day['day'])) ?></div>
          <div style="flex:1;background:var(--border);height:20px;border-radius:2px;position:relative">
            <div style="width:<?= $pct ?>%;height:20px;border-radius:2px;background:rgba(0,207,255,.3);border-right:2px solid var(--cyan)"></div>
          </div>
          <div style="font-size:12px;color:var(--cyan);font-family:var(--display);min-width:24px;text-align:right"><?= $day['cnt'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

</div>

<!-- Actividad reciente -->
<div class="section-hd"><h2>⚡ Actividad reciente</h2></div>
<div class="admin-table-wrap">
  <table>
    <thead><tr><th>Usuario</th><th>Lab</th><th>Dificultad</th><th>Pts</th><th>Cuando</th></tr></thead>
    <tbody>
    <?php foreach($recent as $r): ?>
      <tr>
        <td><?= htmlspecialchars($r['avatar']) ?> <?= htmlspecialchars($r['username']) ?></td>
        <td><?= htmlspecialchars($r['lab']) ?></td>
        <td><span class="badge" style="color:<?= diffColor($r['difficulty']) ?>;border-color:<?= diffColor($r['difficulty']) ?>40"><?= diffLabel($r['difficulty']) ?></span></td>
        <td style="color:var(--green)">+<?= $r['points_awarded'] ?></td>
        <td style="color:var(--dim);font-size:10px"><?= date('d/m H:i', strtotime($r['solved_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

</div><!-- /admin-wrap -->
<script>
// Cierra el dropdown de exportar al hacer clic fuera
document.addEventListener('click', function(e) {
  document.querySelectorAll('.admin-export-menu.open').forEach(function(m) {
    if (!m.contains(e.target)) m.classList.remove('open');
  });
});
</script>
</body></html>
