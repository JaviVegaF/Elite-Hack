<?php
// helpers.php — Funciones de validación compartidas

/**
 * Valida que la contraseña cumpla todos los requisitos de seguridad.
 * Devuelve null si es válida, o el mensaje de error (ya traducido) si no.
 */
function validatePassword(string $password): ?string {
    if (strlen($password) < 8) {
        return t('pass_err_short');
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return t('pass_err_upper');
    }
    if (!preg_match('/[a-z]/', $password)) {
        return t('pass_err_lower');
    }
    if (!preg_match('/[0-9]/', $password)) {
        return t('pass_err_number');
    }
    if (!preg_match('/[\W_]/', $password)) {  // \W = no alfanumérico, _ incluido con _
        return t('pass_err_symbol');
    }
    return null; // válida
}

/**
 * Comprueba si un username ya existe en la BD (excluyendo un ID).
 */
function usernameExists(PDO $pdo, string $username, int $excludeId = 0): bool {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1");
    $stmt->execute([$username, $excludeId]);
    return (bool)$stmt->fetch();
}

/**
 * Comprueba si un email ya existe en la BD (excluyendo un ID).
 */
function emailExists(PDO $pdo, string $email, int $excludeId = 0): bool {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
    $stmt->execute([$email, $excludeId]);
    return (bool)$stmt->fetch();
}
