<?php
// mailer.php — Configuración SMTP centralizada (IONOS, sin Composer)
// ──────────────────────────────────────────────────────────────────

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

// ── Credenciales IONOS — cargadas desde config.php (fuera de public/) ──
if (!defined('SMTP_HOST')) require_once dirname(__DIR__) . '/config.php';

/**
 * Devuelve una instancia de PHPMailer configurada con IONOS SMTP.
 */
function createMailer(): PHPMailer {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;
    $mail->Password   = SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = 'UTF-8';
    $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
    return $mail;
}

/**
 * Envuelve cualquier contenido en la plantilla HTML de Elite Hack.
 *
 * @param string $title    Título grande que aparece en la cabecera
 * @param string $content  HTML del cuerpo del mensaje (párrafos, bloques, botones…)
 * @param string $footer   Texto pequeño del pie (opcional)
 */
function emailTemplate(string $title, string $content, string $footer = ''): string {
    $year        = date('Y');
    $footerHtml  = $footer
        ? '<p style="margin:0;color:#3a4a5c;font-size:11px;">' . htmlspecialchars($footer) . '</p>'
        : '';

    return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>{$title}</title>
</head>
<body style="margin:0;padding:0;background:#080b10;font-family:'Courier New',monospace;">

  <!-- Fondo con grid -->
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#080b10;background-image:linear-gradient(rgba(0,255,159,.03) 1px,transparent 1px),linear-gradient(90deg,rgba(0,255,159,.03) 1px,transparent 1px);background-size:40px 40px;">
    <tr>
      <td align="center" style="padding:40px 16px;">

        <!-- Contenedor principal -->
        <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">

          <!-- Cabecera -->
          <tr>
            <td style="background:#0d1117;border:1px solid #1a2332;border-bottom:none;padding:32px 36px 24px;">
              <!-- Barra superior de color -->
              <div style="height:2px;background:linear-gradient(90deg,#00ff9f,#00cfff);margin-bottom:28px;"></div>
              <!-- Logo -->
              <p style="margin:0 0 4px;font-size:10px;color:#3a4a5c;letter-spacing:4px;text-transform:uppercase;">// {$title}</p>
              <p style="margin:0;font-size:42px;font-weight:bold;letter-spacing:4px;color:#ffffff;line-height:1;">ELITE<span style="color:#00ff9f;">&nbsp;HACK</span></p>
            </td>
          </tr>

          <!-- Cuerpo -->
          <tr>
            <td style="background:#0d1117;border-left:1px solid #1a2332;border-right:1px solid #1a2332;padding:0 36px 32px;">
              {$content}
            </td>
          </tr>

          <!-- Pie -->
          <tr>
            <td style="background:#080b10;border:1px solid #1a2332;border-top:1px solid #00ff9f;padding:20px 36px;text-align:center;">
              {$footerHtml}
              <p style="margin:8px 0 0;color:#1a2332;font-size:10px;letter-spacing:2px;">
                © {$year} ELITE HACK · <a href="https://elite-hack.com" style="color:#1a2332;text-decoration:none;">elite-hack.com</a>
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>

</body>
</html>
HTML;
}

/**
 * Genera un bloque de código / código de verificación destacado.
 */
function emailCode(string $code): string {
    return <<<HTML
<div style="margin:28px 0;text-align:center;">
  <div style="display:inline-block;background:#080b10;border:1px solid #00ff9f;padding:18px 40px;">
    <span style="font-size:36px;font-weight:bold;letter-spacing:12px;color:#00ff9f;font-family:'Courier New',monospace;">{$code}</span>
  </div>
</div>
HTML;
}

/**
 * Genera un botón de llamada a la acción.
 */
function emailButton(string $text, string $url): string {
    return <<<HTML
<div style="margin:28px 0;text-align:center;">
  <a href="{$url}" style="display:inline-block;background:#00ff9f;color:#080b10;font-family:'Courier New',monospace;font-size:12px;font-weight:bold;letter-spacing:3px;text-transform:uppercase;text-decoration:none;padding:14px 36px;">{$text}</a>
</div>
HTML;
}

/**
 * Genera una fila de datos clave → valor (para el email de contacto).
 */
function emailRow(string $label, string $value): string {
    $safeValue = nl2br(htmlspecialchars($value));
    return <<<HTML
<tr>
  <td style="padding:8px 0;border-bottom:1px solid #1a2332;vertical-align:top;width:100px;">
    <span style="font-size:10px;color:#3a4a5c;letter-spacing:2px;text-transform:uppercase;">{$label}</span>
  </td>
  <td style="padding:8px 0 8px 16px;border-bottom:1px solid #1a2332;color:#c8d8e8;font-size:13px;">{$safeValue}</td>
</tr>
HTML;
}
