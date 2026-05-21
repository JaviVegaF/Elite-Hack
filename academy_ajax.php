<?php

require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['ok' => false, 'error' => 'Not authenticated']);
    exit;
}

$body   = json_decode(file_get_contents('php://input'), true);
$action = $body['action'] ?? '';
$userId = currentUser()['id'];
$pdo    = getDB();

if ($action === 'mark_section') {
    $secId = (int)($body['section_id'] ?? 0);
    $modId = (int)($body['module_id']  ?? 0);

    if (!$secId || !$modId) {
        echo json_encode(['ok' => false, 'error' => 'Missing params']);
        exit;
    }

    // Verificación--> sesión pertenece a módulo
    $secCheck = $pdo->prepare("SELECT id FROM academy_sections WHERE id=? AND module_id=?");
    $secCheck->execute([$secId, $modId]);
    if (!$secCheck->fetch()) {
        echo json_encode(['ok' => false, 'error' => 'Invalid section']);
        exit;
    }

    // Total secciones del módulo
    $total = (int)$pdo->prepare("SELECT COUNT(*) FROM academy_sections WHERE module_id=?")->execute([$modId]) ? 0 : 0;
    $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM academy_sections WHERE module_id=?");
    $totalStmt->execute([$modId]);
    $total = (int)$totalStmt->fetchColumn();

    // Cargar progreso actual
    $tpStmt = $pdo->prepare("SELECT * FROM academy_theory_progress WHERE user_id=? AND module_id=?");
    $tpStmt->execute([$userId, $modId]);
    $tp = $tpStmt->fetch();

    $done = $tp ? json_decode($tp['sections_done'] ?? '[]', true) : [];
    if (!in_array($secId, $done)) {
        $done[] = $secId;
    }

    $completed     = count($done) >= $total;
    $pointsAwarded = $tp ? (bool)$tp['points_awarded'] : false;
    $newPoints     = 0;

    // Esto da los piuntos si se acabó la teoría
    if ($completed && !$pointsAwarded) {
        $modPoints = $pdo->prepare("SELECT points_theory FROM academy_modules WHERE id=?");
        $modPoints->execute([$modId]);
        $pts = (int)$modPoints->fetchColumn();

        $pdo->prepare("UPDATE users SET total_score = total_score + ? WHERE id=?")
            ->execute([$pts, $userId]);
        $pointsAwarded = true;
        $newPoints = $pts;
    }

    $completedAt = $completed ? date('Y-m-d H:i:s') : null;

    if ($tp) {
        $pdo->prepare("UPDATE academy_theory_progress SET sections_done=?, completed=?, points_awarded=?, completed_at=? WHERE user_id=? AND module_id=?")
            ->execute([json_encode($done), $completed ? 1 : 0, $pointsAwarded ? 1 : 0, $completedAt, $userId, $modId]);
    } else {
        $pdo->prepare("INSERT INTO academy_theory_progress (user_id, module_id, sections_done, completed, points_awarded, completed_at) VALUES (?,?,?,?,?,?)")
            ->execute([$userId, $modId, json_encode($done), $completed ? 1 : 0, $pointsAwarded ? 1 : 0, $completedAt]);
    }

    $pct = $total > 0 ? round(count($done) / $total * 100) : 0;

    echo json_encode([
        'ok'        => true,
        'pct'       => $pct,
        'completed' => $completed,
        'pts'       => $newPoints,
    ]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Unknown action']);
