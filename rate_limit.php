<?php
// rate_limit.php Este fichero l oque hace es limitar el número de intentos

function getRealIp(): string {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR']
       ?? $_SERVER['HTTP_X_REAL_IP']
       ?? $_SERVER['REMOTE_ADDR']
       ?? '0.0.0.0';
    return trim(explode(',', $ip)[0]);
}


function checkRateLimit(PDO $pdo, string $key, int $maxAttempts = 10, int $windowSecs = 86400): array {
    // Limpiar las entradsa antiguas
    if (random_int(1, 20) === 1) {
        $pdo->prepare("DELETE FROM rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL ? SECOND)")
            ->execute([$windowSecs * 2]);
    }

    // Contar intentos 
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS cnt,
               MIN(created_at) AS oldest
        FROM rate_limits
        WHERE rl_key = ?
          AND created_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)
    ");
    $stmt->execute([$key, $windowSecs]);
    $row = $stmt->fetch();

    $attempts   = (int)($row['cnt'] ?? 0);
    $remaining  = max(0, $maxAttempts - $attempts);
    $blocked    = $attempts >= $maxAttempts;


    $retryAfter = 0;
    if ($blocked && $row['oldest']) {
        $oldestTs   = strtotime($row['oldest']);
        $retryAfter = max(0, ($oldestTs + $windowSecs) - time());
    }

    return [
        'blocked'     => $blocked,
        'attempts'    => $attempts,
        'remaining'   => $remaining,
        'retry_after' => $retryAfter,
    ];
}


function recordAttempt(PDO $pdo, string $key): void {
    $pdo->prepare("INSERT INTO rate_limits (rl_key) VALUES (?)")
        ->execute([$key]);
}


function formatRetryAfter(int $seconds): string {
    if ($seconds <= 0)   return 'unos segundos';
    if ($seconds < 60)   return $seconds . ' segundos';
    if ($seconds < 3600) return round($seconds / 60) . ' minutos';
    return round($seconds / 3600) . ' horas';
}


function verifyRecaptcha(string $token, float $minScore = 0.5, string $expectedAction = ''): bool {
    if ($token === '') return false;

    if (!defined('RECAPTCHA_SECRET_KEY')) return false;

    $url  = 'https://www.google.com/recaptcha/api/siteverify';
    $data = http_build_query([
        'secret'   => RECAPTCHA_SECRET_KEY,
        'response' => $token,
        'remoteip' => getRealIp(),
    ]);

    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/x-www-form-urlencoded',
            'content' => $data,
            'timeout' => 5,
        ],
    ]);

    $response = @file_get_contents($url, false, $ctx);

    if ($response === false) return true;

    $result = json_decode($response, true);

    if (!empty($result['error-codes'])) {
        error_log('[reCAPTCHA] Errores: ' . implode(', ', $result['error-codes']));
    }

    if (($result['success'] ?? false) !== true) return false;

    if (($result['score'] ?? 0.0) < $minScore) {
        error_log('[reCAPTCHA] Score bajo: ' . ($result['score'] ?? 'n/a') . ' para IP ' . getRealIp());
        return false;
    }

    if ($expectedAction !== '' && ($result['action'] ?? '') !== $expectedAction) {
        error_log('[reCAPTCHA] Acción no coincide: esperada=' . $expectedAction . ' recibida=' . ($result['action'] ?? 'ninguna'));
        return false;
    }

    return true;
}
