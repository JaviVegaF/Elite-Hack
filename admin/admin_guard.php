<?php
// admin/admin_guard.php
// Incluir en TODAS las páginas del panel de admin

require_once __DIR__ . '/../lang.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';

// ── Cambia esto por tu nombre de usuario ──
define('ADMIN_USERNAME', 'Habye');

function requireAdmin(): void {
    if (!isLoggedIn() || currentUser()['username'] !== ADMIN_USERNAME) {
        header('Location: ../index.php');
        exit;
    }
}

function adminUser(): array {
    return currentUser();
}

// Colores por dificultad para usar en tablas
function diffColor(string $diff): string {
    return match($diff) {
        'easy'      => '#00ff9f',
        'medium'    => '#ffcc00',
        'hard'      => '#ff2d5a',
        'pesadilla' => '#a020f0',
        default     => '#3a4a5c',
    };
}

function diffLabel(string $diff): string {
    return match($diff) {
        'easy'      => 'Fácil',
        'medium'    => 'Medio',
        'hard'      => 'Difícil',
        'pesadilla' => 'Pesadilla',
        default     => $diff,
    };
}
// Auto-crear columna is_banned si no existe
$pdo = getDB();
try {
    $pdo->query("SELECT is_banned FROM users LIMIT 1");
} catch (PDOException $e) {
    $pdo->exec("ALTER TABLE users ADD COLUMN is_banned TINYINT(1) NOT NULL DEFAULT 0");
}