<?php
// friends_ajax.php — Gestión de amistades via AJAX
// IMPORTANTE: session_start ANTES de cualquier output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
// No incluimos lang.php para evitar output antes de headers

header('Content-Type: application/json; charset=utf-8');

// Bloquear acceso no autenticado
if (!isLoggedIn()) {
    echo json_encode(['ok' => false, 'msg' => 'Not authenticated']);
    exit;
}

$pdo    = getDB();
$me     = (int)currentUser()['id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$uid    = (int)($_POST['uid'] ?? $_GET['uid'] ?? 0);

switch ($action) {

    // ── Enviar solicitud ──
    case 'send':
        if (!$uid || $uid === $me) {
            echo json_encode(['ok' => false, 'msg' => 'Invalid user']);
            exit;
        }
        // Verificar que el usuario destino existe
        $check = $pdo->prepare("SELECT id FROM users WHERE id=?");
        $check->execute([$uid]);
        if (!$check->fetch()) {
            echo json_encode(['ok' => false, 'msg' => 'User not found']);
            exit;
        }
        // Comprobar si ya existe relación
        $exists = $pdo->prepare("SELECT id, status, sender_id FROM friendships WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) LIMIT 1");
        $exists->execute([$me, $uid, $uid, $me]);
        $row = $exists->fetch();
        if ($row) {
            // Si fue rechazada por cualquiera, borrarla y permitir reenviar
            if ($row['status'] === 'rejected') {
                $pdo->prepare("DELETE FROM friendships WHERE id=?")->execute([$row['id']]);
                // Continuar e insertar nueva
            } elseif ($row['status'] === 'accepted') {
                echo json_encode(['ok' => false, 'msg' => 'Already friends', 'status' => 'accepted']);
                exit;
            } elseif ($row['status'] === 'pending') {
                echo json_encode(['ok' => false, 'msg' => 'Request already pending', 'status' => 'pending']);
                exit;
            }
        }
        $pdo->prepare("INSERT INTO friendships (sender_id, receiver_id, status) VALUES (?, ?, 'pending')")
            ->execute([$me, $uid]);
        echo json_encode(['ok' => true, 'msg' => '✓ Request sent', 'new_status' => 'pending']);
        break;

    // ── Aceptar solicitud ──
    case 'accept':
        if (!$uid) { echo json_encode(['ok'=>false,'msg'=>'Invalid']); exit; }
        $upd = $pdo->prepare("UPDATE friendships SET status='accepted' WHERE sender_id=? AND receiver_id=? AND status='pending'");
        $upd->execute([$uid, $me]);
        echo json_encode(['ok' => true, 'msg' => '✓ Request accepted', 'new_status' => 'accepted']);
        break;

    // ── Rechazar solicitud ──
    case 'reject':
        if (!$uid) { echo json_encode(['ok'=>false,'msg'=>'Invalid']); exit; }
        $pdo->prepare("UPDATE friendships SET status='rejected' WHERE sender_id=? AND receiver_id=? AND status='pending'")
            ->execute([$uid, $me]);
        echo json_encode(['ok' => true, 'msg' => 'Request rejected', 'new_status' => 'rejected']);
        break;

    // ── Eliminar amistad ──
    case 'remove':
        if (!$uid) { echo json_encode(['ok'=>false,'msg'=>'Invalid']); exit; }
        $pdo->prepare("DELETE FROM friendships WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)")
            ->execute([$me, $uid, $uid, $me]);
        echo json_encode(['ok' => true, 'msg' => 'Friend removed', 'new_status' => 'none']);
        break;

    // ── Obtener solicitudes pendientes para el receptor (el usuario actual) ──
    case 'get_requests':
        $stmt = $pdo->prepare("
            SELECT f.sender_id, u.username, u.avatar,
                   f.created_at,
                   DATE_FORMAT(f.created_at, '%Y-%m-%d %H:%i:%s') AS created_fmt
            FROM friendships f
            JOIN users u ON u.id = f.sender_id
            WHERE f.receiver_id = ?
              AND f.status = 'pending'
            ORDER BY f.created_at DESC
            LIMIT 20
        ");
        $stmt->execute([$me]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode([
            'ok'       => true,
            'requests' => $rows,
            'count'    => count($rows),
        ]);
        break;

    default:
        echo json_encode(['ok' => false, 'msg' => 'Unknown action: ' . htmlspecialchars($action)]);
}
