<?php
// test_email.php — Script de diagnóstico de email
// ─────────────────────────────────────────────────
// IMPORTANTE: Bórralo del servidor cuando termines de usarlo.

// ── Configuración — pon tus datos reales aquí ──────────
$smtpHost = 'smtp.ionos.es';          // prueba también smtp.ionos.com
$smtpUser = 'no-reply@elite-hack.com';
$smtpPass = 'Aupaatleti12!!';
$smtpPort = 465;
$sendTo   = 'admin@elite-hack.com';   // donde quieres recibir el test
// ───────────────────────────────────────────────────────

echo '<pre style="font-family:monospace;background:#111;color:#0f0;padding:20px;">';
echo "=== ELITE HACK — Diagnóstico de email ===\n\n";

// 1. Comprobar ficheros PHPMailer
echo "[ 1 ] Ficheros PHPMailer...\n";
$files = [
    __DIR__ . '/phpmailer/Exception.php',
    __DIR__ . '/phpmailer/PHPMailer.php',
    __DIR__ . '/phpmailer/SMTP.php',
];
$ok = true;
foreach ($files as $f) {
    $exists = file_exists($f);
    echo "      " . ($exists ? "✓" : "✗") . " " . basename($f) . "\n";
    if (!$exists) $ok = false;
}
if (!$ok) { echo "\n  ► Faltan ficheros en /phpmailer/ — súbelos primero.\n</pre>"; exit; }

// 2. Cargar PHPMailer
echo "\n[ 2 ] Cargando PHPMailer...\n";
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';
echo "      ✓ Cargado correctamente\n";

// 3. Intentar conexión SMTP con debug visible
echo "\n[ 3 ] Conectando a {$smtpHost}:{$smtpPort}...\n";
$mail = new PHPMailer(true);
$mail->SMTPDebug  = SMTP::DEBUG_SERVER; // muestra toda la conversación SMTP
$mail->Debugoutput = function($str, $level) {
    echo "      | " . trim($str) . "\n";
};

try {
    $mail->isSMTP();
    $mail->Host       = $smtpHost;
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtpUser;
    $mail->Password   = $smtpPass;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = $smtpPort;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom($smtpUser, 'ELITE HACK Test');
    $mail->addAddress($sendTo);
    $mail->Subject = '[TEST] Email de diagnóstico — ' . date('H:i:s');
    $mail->isHTML(false);
    $mail->Body = "Si recibes este mensaje, el envío de emails funciona correctamente.\n\nFecha: " . date('Y-m-d H:i:s');

    $mail->send();
    echo "\n[ ✓ ] EMAIL ENVIADO correctamente a {$sendTo}\n";
    echo "      Comprueba la bandeja de entrada (y la carpeta de spam).\n";

} catch (Exception $e) {
    echo "\n[ ✗ ] ERROR al enviar:\n";
    echo "      " . $mail->ErrorInfo . "\n\n";

    // Diagnóstico del error
    $err = strtolower($mail->ErrorInfo);
    echo "[ ? ] Diagnóstico:\n";
    if (str_contains($err, 'could not connect') || str_contains($err, 'connection refused')) {
        echo "      El servidor no puede conectar a {$smtpHost}:{$smtpPort}.\n";
        echo "      → Prueba a cambiar a smtp.ionos.com o al puerto 587.\n";
    } elseif (str_contains($err, 'authentication') || str_contains($err, 'password') || str_contains($err, 'credentials')) {
        echo "      Credenciales incorrectas.\n";
        echo "      → Verifica usuario y contraseña en el panel de IONOS.\n";
    } elseif (str_contains($err, 'sender') || str_contains($err, 'not allowed')) {
        echo "      La dirección de remitente no está permitida.\n";
        echo "      → El From debe ser exactamente el mismo dominio que el buzón SMTP.\n";
    } elseif (str_contains($err, 'certificate') || str_contains($err, 'ssl')) {
        echo "      Error de certificado SSL.\n";
        echo "      → Prueba con puerto 587 y STARTTLS en lugar de 465/SSL.\n";
    } else {
        echo "      Revisa el log de debug de arriba para más detalles.\n";
    }
}

echo "\n=== Fin del diagnóstico ===\n";
echo '</pre>';
echo '<p style="color:red;font-family:monospace;">⚠ Borra este fichero del servidor cuando termines.</p>';
