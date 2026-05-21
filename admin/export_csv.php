<?php
require_once 'admin_guard.php';
requireAdmin();

$pdo  = getDB();
$type = $_GET['type'] ?? '';

// ── Tipos permitidos ──────────────────────────────────────────
$allowed = ['ranking','users','labs','stats','solves','flags','academy'];
if (!in_array($type, $allowed)) {
    http_response_code(400);
    die('Tipo de exportación no válido.');
}

// ── Función helper: fuerza descarga CSV ──────────────────────
function sendCSV(string $filename, array $headers, array $rows): void
{
    $filename = preg_replace('/[^a-z0-9_\-]/i', '_', $filename);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '_' . date('Ymd_His') . '.csv"');
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');

    $out = fopen('php://output', 'w');
    // BOM UTF-8 para que Excel lo abra bien
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// ────────────────────────────────────────────────────────────────
// RANKING — Top usuarios (sin límite)
// ────────────────────────────────────────────────────────────────
if ($type === 'ranking') {
    $rows = $pdo->query("
        SELECT
            ROW_NUMBER() OVER (ORDER BY u.total_score DESC, u.created_at ASC) AS posicion,
            u.username,
            u.avatar,
            u.total_score                                                      AS puntos,
            COUNT(s.id)                                                        AS labs_resueltos,
            COALESCE(u.register_country,'–')                                   AS pais,
            COALESCE(u.country_code,'–')                                       AS codigo_pais,
            DATE(u.created_at)                                                 AS registrado
        FROM users u
        LEFT JOIN solves s ON s.user_id = u.id
        WHERE u.is_banned = 0
        GROUP BY u.id
        ORDER BY u.total_score DESC, u.created_at ASC
    ")->fetchAll(PDO::FETCH_NUM);

    sendCSV('ranking', [
        'Posición','Username','Avatar','Puntos','Labs resueltos','País','Código país','Registrado'
    ], $rows);
}

// ────────────────────────────────────────────────────────────────
// USERS — Lista completa de usuarios
// ────────────────────────────────────────────────────────────────
if ($type === 'users') {
    // Detectar qué columnas opcionales existen
    $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    $hasAdmin     = in_array('is_admin',   $cols);
    $hasLastLogin = in_array('last_login', $cols);
    $hasBanned    = in_array('is_banned',  $cols);
    $hasCountry   = in_array('register_country', $cols);
    $hasCode      = in_array('country_code', $cols);

    $select = "u.id, u.username, u.email, u.total_score";
    $select .= ", (SELECT COUNT(*) FROM solves WHERE user_id=u.id) AS labs_resueltos";
    $select .= $hasBanned    ? ", IF(u.is_banned,'Sí','No') AS baneado"         : ", 'N/A' AS baneado";
    $select .= $hasAdmin     ? ", IF(u.is_admin,'Sí','No') AS admin"             : ", 'N/A' AS admin";
    $select .= $hasCountry   ? ", COALESCE(u.register_country,'–') AS pais"      : ", '–' AS pais";
    $select .= $hasCode      ? ", COALESCE(u.country_code,'–') AS codigo_pais"   : ", '–' AS codigo_pais";
    $select .= ", DATE(u.created_at) AS registrado";
    $select .= $hasLastLogin ? ", COALESCE(u.last_login,'–') AS ultimo_login"    : ", '–' AS ultimo_login";

    $rows = $pdo->query("SELECT $select FROM users u ORDER BY u.total_score DESC")
                ->fetchAll(PDO::FETCH_NUM);

    sendCSV('usuarios', [
        'ID','Username','Email','Puntos','Labs resueltos','Baneado','Admin',
        'País','Código país','Registrado','Último login'
    ], $rows);
}

// ────────────────────────────────────────────────────────────────
// LABS — Todos los challenges
// ────────────────────────────────────────────────────────────────
if ($type === 'labs') {
    // Asegurar que la columna download_url existe (puede no existir en instancias antiguas)
    try { $pdo->query("SELECT download_url FROM challenges LIMIT 1"); }
    catch (PDOException $e) { $pdo->exec("ALTER TABLE challenges ADD COLUMN download_url VARCHAR(500) NULL"); }

    $rows = $pdo->query("
        SELECT
            c.id,
            c.name                                                      AS nombre,
            COALESCE(c.category,'–')                                    AS categoria,
            c.difficulty                                                AS dificultad,
            c.points                                                    AS puntos,
            IF(c.is_active,'Activo','Inactivo')                         AS estado,
            (SELECT COUNT(*) FROM solves WHERE challenge_id=c.id)       AS solves,
            (SELECT COUNT(*) FROM flag_submissions WHERE challenge_id=c.id AND is_correct=0) AS flags_incorrectas,
            COALESCE(c.download_url,'–')                                AS url_descarga,
            LEFT(COALESCE(c.description,''),120)                        AS descripcion_corta
        FROM challenges c
        ORDER BY FIELD(c.difficulty,'easy','medium','hard','pesadilla'), c.points ASC
    ")->fetchAll(PDO::FETCH_NUM);

    sendCSV('labs', [
        'ID','Nombre','Categoría','Dificultad','Puntos','Estado',
        'Solves','Flags incorrectas','URL descarga','Descripción (120c)'
    ], $rows);
}

// ────────────────────────────────────────────────────────────────
// STATS — Estadísticas generales (una sola tabla resumen)
// ────────────────────────────────────────────────────────────────
if ($type === 'stats') {
    $s = [
        ['Usuarios totales',         $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn()],
        ['Usuarios activos (no ban)',  $pdo->query("SELECT COUNT(*) FROM users WHERE is_banned=0")->fetchColumn()],
        ['Usuarios baneados',          $pdo->query("SELECT COUNT(*) FROM users WHERE is_banned=1")->fetchColumn()],
        ['Nuevos esta semana',         $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(),INTERVAL 7 DAY)")->fetchColumn()],
        ['Nuevos este mes',            $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(),INTERVAL 30 DAY)")->fetchColumn()],
        ['Labs totales',               $pdo->query("SELECT COUNT(*) FROM challenges")->fetchColumn()],
        ['Labs activos',               $pdo->query("SELECT COUNT(*) FROM challenges WHERE is_active=1")->fetchColumn()],
        ['Solves totales',             $pdo->query("SELECT COUNT(*) FROM solves")->fetchColumn()],
        ['Solves hoy',                 $pdo->query("SELECT COUNT(*) FROM solves WHERE DATE(solved_at)=CURDATE()")->fetchColumn()],
        ['Flags enviadas hoy',         $pdo->query("SELECT COUNT(*) FROM flag_submissions WHERE DATE(submitted_at)=CURDATE()")->fetchColumn()],
        ['Flags incorrectas hoy',      $pdo->query("SELECT COUNT(*) FROM flag_submissions WHERE DATE(submitted_at)=CURDATE() AND is_correct=0")->fetchColumn()],
        ['Flags incorrectas total',    $pdo->query("SELECT COUNT(*) FROM flag_submissions WHERE is_correct=0")->fetchColumn()],
        ['Puntuación total repartida', $pdo->query("SELECT COALESCE(SUM(total_score),0) FROM users")->fetchColumn()],
        ['Score medio por usuario',    round($pdo->query("SELECT COALESCE(AVG(total_score),0) FROM users WHERE is_banned=0")->fetchColumn(), 2)],
        ['Módulos academy completados',$pdo->query("SELECT COUNT(*) FROM academy_theory_progress WHERE completed=1")->fetchColumn()],
        ['Exámenes superados',         $pdo->query("SELECT COUNT(*) FROM academy_exam_attempts WHERE passed=1")->fetchColumn()],
        ['Países distintos',           $pdo->query("SELECT COUNT(DISTINCT country_code) FROM users WHERE country_code IS NOT NULL AND country_code!='' AND country_code NOT IN ('','XX')")->fetchColumn()],
        ['Exportado el',               date('d/m/Y H:i:s')],
    ];

    // Usuarios por país (apéndice)
    $byCountry = $pdo->query("
        SELECT register_country, country_code, COUNT(*) AS total, SUM(total_score) AS score_sum
        FROM users
        WHERE register_country IS NOT NULL AND register_country NOT IN ('Unknown','Local','')
        GROUP BY country_code, register_country
        ORDER BY total DESC
    ")->fetchAll(PDO::FETCH_NUM);

    $rows = array_merge(
        [['MÉTRICAS GENERALES', '']],
        $s,
        [['', ''], ['USUARIOS POR PAÍS', ''], ['País', 'Código', 'Usuarios', 'Score total']],
        $byCountry
    );

    // Reajustar a 2 columnas para la primera parte (las métricas solo tienen 2)
    $out = fopen('php://output', 'w');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="estadisticas_' . date('Ymd_His') . '.csv"');
    header('Cache-Control: no-cache, must-revalidate');
    fputs($out, "\xEF\xBB\xBF");
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// ────────────────────────────────────────────────────────────────
// SOLVES — Historial completo de resoluciones
// ────────────────────────────────────────────────────────────────
if ($type === 'solves') {
    $limit = min((int)($_GET['limit'] ?? 5000), 50000);
    $stmt  = $pdo->prepare("
        SELECT
            s.id,
            u.username,
            c.name                          AS lab,
            c.category                      AS categoria,
            c.difficulty                    AS dificultad,
            s.points_awarded                AS puntos,
            DATE(s.solved_at)               AS fecha,
            TIME(s.solved_at)               AS hora,
            COALESCE(u.register_country,'–') AS pais_usuario
        FROM solves s
        JOIN users u ON s.user_id = u.id
        JOIN challenges c ON s.challenge_id = c.id
        ORDER BY s.solved_at DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    $rows = $stmt->fetchAll(PDO::FETCH_NUM);

    sendCSV('solves', [
        'ID','Username','Lab','Categoría','Dificultad','Puntos','Fecha','Hora','País usuario'
    ], $rows);
}

// ────────────────────────────────────────────────────────────────
// FLAGS — Submissions (correctas + incorrectas)
// ────────────────────────────────────────────────────────────────
if ($type === 'flags') {
    $limit = min((int)($_GET['limit'] ?? 5000), 50000);
    $stmt  = $pdo->prepare("
        SELECT
            fs.id,
            u.username,
            c.name                              AS lab,
            fs.submitted_flag,
            IF(fs.is_correct,'Correcta','Incorrecta') AS resultado,
            DATE(fs.submitted_at)               AS fecha,
            TIME(fs.submitted_at)               AS hora
        FROM flag_submissions fs
        JOIN users u ON fs.user_id = u.id
        JOIN challenges c ON fs.challenge_id = c.id
        ORDER BY fs.submitted_at DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    $rows = $stmt->fetchAll(PDO::FETCH_NUM);

    sendCSV('flag_submissions', [
        'ID','Username','Lab','Flag enviada','Resultado','Fecha','Hora'
    ], $rows);
}

// ────────────────────────────────────────────────────────────────
// ACADEMY — Progreso de academy por usuario
// ────────────────────────────────────────────────────────────────
if ($type === 'academy') {
    $rows = $pdo->query("
        SELECT
            u.username,
            COUNT(DISTINCT atp.module_id)                                       AS modulos_completados,
            COUNT(DISTINCT CASE WHEN aea.passed=1 THEN aea.module_id END)       AS examenes_superados,
            COUNT(DISTINCT CASE WHEN aea.passed=0 THEN aea.module_id END)       AS examenes_fallidos,
            COALESCE(u.register_country,'–')                                    AS pais,
            DATE(u.created_at)                                                  AS registrado
        FROM users u
        LEFT JOIN academy_theory_progress atp ON atp.user_id = u.id AND atp.completed = 1
        LEFT JOIN academy_exam_attempts    aea ON aea.user_id = u.id
        WHERE u.is_banned = 0
        GROUP BY u.id
        HAVING modulos_completados > 0 OR examenes_superados > 0
        ORDER BY modulos_completados DESC, examenes_superados DESC
    ")->fetchAll(PDO::FETCH_NUM);

    sendCSV('academy_progreso', [
        'Username','Módulos completados','Exámenes superados','Exámenes fallidos','País','Registrado'
    ], $rows);
}
