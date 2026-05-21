<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'rate_limit.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['correct' => false, 'message' => 'Debes iniciar sesión para enviar flags.']);
    exit;
}

$body         = json_decode(file_get_contents('php://input'), true);
$challenge_id = isset($body['challenge_id']) ? (int)$body['challenge_id'] : 0;
$submitted    = isset($body['flag'])         ? trim($body['flag'])         : '';

if (!$challenge_id || $submitted === '') {
    echo json_encode(['correct' => false, 'message' => 'Datos incompletos.']);
    exit;
}

$pdo  = getDB();
$user = currentUser();

// ── Rate limiting: 10 intentos incorrectos por reto y usuario al día ──
$rlKey = 'flag:' . $user['id'] . ':' . $challenge_id;
$rl    = checkRateLimit($pdo, $rlKey);
if ($rl['blocked']) {
    echo json_encode([
        'correct' => false,
        'message' => '⛔ Demasiados intentos en este reto. Vuelve en ' . formatRetryAfter($rl['retry_after']) . '.',
    ]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, flag, points FROM challenges WHERE id=? AND is_active=1");
$stmt->execute([$challenge_id]);
$challenge = $stmt->fetch();

if (!$challenge) {
    echo json_encode(['correct' => false, 'message' => 'Reto no encontrado.']);
    exit;
}

$is_correct = hash_equals($challenge['flag'], $submitted);

// Registrar intento de flag en la tabla de auditoría
try {
    $pdo->prepare("INSERT INTO flag_submissions (user_id, challenge_id, submitted_flag, is_correct) VALUES (?,?,?,?)")
        ->execute([$user['id'], $challenge_id, $submitted, $is_correct ? 1 : 0]);
} catch (PDOException $e) { /* no bloqueamos */ }

if ($is_correct) {
    $check = $pdo->prepare("SELECT id FROM solves WHERE user_id=? AND challenge_id=?");
    $check->execute([$user['id'], $challenge_id]);

    if (!$check->fetch()) {
        $pdo->prepare("INSERT INTO solves (user_id, challenge_id, points_awarded) VALUES (?,?,?)")
            ->execute([$user['id'], $challenge_id, $challenge['points']]);
        echo json_encode(['correct' => true, 'points' => $challenge['points']]);
    } else {
        echo json_encode(['correct' => true, 'points' => 0, 'message' => 'Ya resuelto anteriormente.']);
    }
} else {
    // Solo contar intentos fallidos en el rate limiter
    recordAttempt($pdo, $rlKey);
    echo json_encode(['correct' => false, 'message' => 'Flag incorrecta. Intentos restantes hoy: ' . ($rl['remaining'] - 1) . '.']);
}
