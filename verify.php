<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
require_once 'rate_limit.php';
$page = 'login';

if (isLoggedIn()) { header('Location: index.php'); exit; }

// Si no hay sesión de verificación pendiente, al registro
if (empty($_SESSION['pending_verify'])) {
    header('Location: register.php'); exit;
}

$pending  = $_SESSION['pending_verify'];
$userId   = (int)$pending['user_id'];
$email    = $pending['email'];
$username = $pending['username'];

// Enmascaro el email para antes de mostrar
function maskEmail(string $email): string {
    [$local, $domain] = explode('@', $email, 2);
    $maskedLocal  = substr($local, 0, 1) . str_repeat('*', max(1, strlen($local) - 1));
    $domainParts  = explode('.', $domain);
    $maskedDomain = substr($domainParts[0], 0, 2) . str_repeat('*', max(1, strlen($domainParts[0]) - 2));
    $ext          = implode('.', array_slice($domainParts, 1));
    return $maskedLocal . '@' . $maskedDomain . '.' . $ext;
}

$maskedEmail = maskEmail($email);
$error   = '';
$info    = '';

$pdo = getDB();

// Con esto reenvío el código
if (isset($_GET['resend'])) {
    // Aquí está el rate limit
    $last = $pdo->prepare("SELECT created_at FROM email_verifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $last->execute([$userId]);
    $row = $last->fetch();

    if ($row && (time() - strtotime($row['created_at'])) < 60) {
        $info = t('verify_info_wait');
    } else {
        $pdo->prepare("DELETE FROM email_verifications WHERE user_id = ?")->execute([$userId]);

        // Generar un nuevo código.... 
        $newCode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $pdo->prepare("INSERT INTO email_verifications (user_id, code, expires_at)
                       VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))")
            ->execute([$userId, $newCode]);

        // Envio mail
        try {
            require_once __DIR__ . '/mailer.php';
            $mail = createMailer();
            $mail->addAddress($email, $username);
            $mail->Subject = '[ELITE HACK] Nuevo código de verificación: ' . $newCode;
            $mail->isHTML(true);

            $safeUser = htmlspecialchars($username);
            $content  = '
                <p style="margin:24px 0 8px;font-size:13px;color:#c8d8e8;line-height:1.7;">
                    Hola <span style="color:#00cfff;">' . $safeUser . '</span>,
                </p>
                <p style="margin:0 0 4px;font-size:13px;color:#3a4a5c;line-height:1.7;">
                    Tu nuevo código de verificación es:
                </p>'
                . emailCode($newCode) .
                '<p style="margin:0;font-size:12px;color:#3a4a5c;line-height:1.7;">
                    Caduca en <span style="color:#ffcc00;">15 minutos</span>.
                </p>';

            $mail->Body    = emailTemplate('Verificación de cuenta', $content, 'No respondas a este correo — es automático.');
            $mail->AltBody = "Hola {$username},\n\nTu nuevo código es: {$newCode}\n\nCaduca en 15 minutos.\n\n— ELITE HACK";
            $mail->send();
        } catch (\Exception $e) { /* silencioso */ }

        $info = t('verify_info_sent');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = '';
    if (!empty($_POST['code'])) {
       
        $submitted = preg_replace('/\D/', '', trim($_POST['code']));
    } else {
       
        for ($i = 1; $i <= 6; $i++) {
            $submitted .= preg_replace('/\D/', '', $_POST['d'.$i] ?? '');
        }
    }

    if (strlen($submitted) !== 6) {
        $error = t('verify_err_digits');
    } else {
        $rlKey = 'verify:' . $userId;
        $rl    = checkRateLimit($pdo, $rlKey);
        if ($rl['blocked']) {
            $error = '⛔ Demasiados intentos. Vuelve en ' . formatRetryAfter($rl['retry_after']) . '.';
        } else {
            recordAttempt($pdo, $rlKey);

        $stmt = $pdo->prepare("SELECT id FROM email_verifications
                               WHERE user_id = ? AND code = ? AND expires_at > NOW()
                               LIMIT 1");
        $stmt->execute([$userId, $submitted]);
        $verif = $stmt->fetch();

        if (!$verif) {
            $expiredStmt = $pdo->prepare("SELECT id FROM email_verifications
                                         WHERE user_id = ? AND code = ?");
            $expiredStmt->execute([$userId, $submitted]);
            if ($expiredStmt->fetch()) {
                $error = t('verify_err_expired');
            } else {
                $error = t('verify_err_wrong');
            }
        } else {
            // ✓ Código correcto → activar cuenta
            $pdo->prepare("UPDATE users SET is_verified = 1 WHERE id = ?")->execute([$userId]);
            $pdo->prepare("DELETE FROM email_verifications WHERE user_id = ?")->execute([$userId]);

            // Limpiar sesión de verificación pendiente
            unset($_SESSION['pending_verify']);

            $_SESSION['reg_verified'] = true;
            header('Location: login.php' . ($lang !== 'es' ? '?lang='.$lang : ''));
            exit;
        }
        } 
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" <?= $isRTL ? 'dir="rtl"' : '' ?>>
<head>
  <link rel="icon" type="image/png" sizes="32x32" href="image/favicon_io/32x32.png">
  <link rel="icon" type="image/png" sizes="16x16" href="image/favicon_io/16x16.png">
  <link rel="apple-touch-icon" sizes="180x180" href="image/favicon_io/apple-touch-icon.png">
  <link rel="manifest" href="image/favicon_io/site.webmanifest">
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ELITE HACK — <?= t('verify_page_title') ?></title>
  <link rel="stylesheet" href="style.css"/>
  <style>
  @keyframes fadeUp{from{opacity:0;transform:translateY(24px);}to{opacity:1;transform:translateY(0);}}
  body{display:flex;flex-direction:column;min-height:100vh;}
  .auth-wrap{flex:1;display:flex;align-items:center;justify-content:center;padding:40px 16px;position:relative;z-index:1;}
  .auth-box{width:100%;max-width:440px;border:1px solid var(--border);background:var(--surface);padding:36px;animation:fadeUp .6s ease both;position:relative;}
  .auth-box::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,var(--green),var(--cyan));}
  .auth-sub{font-size:10px;color:var(--dim);letter-spacing:3px;text-transform:uppercase;margin-bottom:6px;}
  .auth-title{font-family:var(--title);font-size:clamp(36px,7vw,52px);line-height:1;letter-spacing:3px;background:linear-gradient(135deg,#fff,var(--green));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;margin-bottom:16px;}
  .auth-desc{font-size:12px;color:var(--dim);line-height:1.7;margin-bottom:24px;}
  .auth-desc strong{color:var(--cyan);}

  .code-wrap{display:flex;gap:8px;justify-content:center;margin-bottom:8px;}
  .code-digit{
    width:46px;height:58px;text-align:center;
    background:var(--bg);border:1px solid var(--border);
    color:var(--text);font-family:var(--title);font-size:28px;
    letter-spacing:0;outline:none;transition:border-color .2s;
    caret-color:var(--green);
  }
  .code-digit:focus{border-color:var(--green);box-shadow:0 0 0 1px rgba(0,255,159,.2);}
  .code-digit.filled{border-color:rgba(0,207,255,.5);}

  .auth-btn{width:100%;font-family:var(--display);font-size:12px;letter-spacing:3px;padding:13px;border:none;cursor:pointer;text-transform:uppercase;transition:all .2s;background:var(--green);color:#080b10;clip-path:polygon(10px 0%,100% 0%,calc(100% - 10px) 100%,0% 100%);margin-top:8px;}
  .auth-btn:hover{background:#fff;}
  .auth-btn:disabled{opacity:.5;cursor:not-allowed;}
  .auth-error{font-size:11px;color:var(--red);background:rgba(255,45,90,.08);border:1px solid rgba(255,45,90,.3);padding:10px 14px;margin-bottom:16px;text-align:center;}
  .auth-info{font-size:11px;color:var(--cyan);background:rgba(0,207,255,.06);border:1px solid rgba(0,207,255,.3);padding:10px 14px;margin-bottom:16px;text-align:center;}
  .resend-wrap{text-align:center;font-size:11px;color:var(--dim);margin-top:18px;}
  .resend-wrap a{color:var(--cyan);text-decoration:none;cursor:pointer;}
  .resend-wrap a:hover{text-decoration:underline;}
  .timer{color:var(--yellow);font-size:11px;display:block;margin-top:6px;letter-spacing:1px;}
  .orb{position:fixed;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(0,255,159,.1) 0%,transparent 70%);top:50%;left:50%;transform:translate(-50%,-50%);pointer-events:none;z-index:0;animation:pulse 4s ease-in-out infinite;}
  @media(max-width:480px){.auth-btn{clip-path:none;}.code-digit{width:38px;height:50px;font-size:22px;}}
  </style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="orb"></div>

<div class="auth-wrap">
  <div class="auth-box">
    <div class="auth-sub"><?= t('verify_sub') ?></div>
    <div class="auth-title"><?= t('verify_title') ?></div>

    <p class="auth-desc">
      <?= sprintf(t('verify_desc'), '<strong>' . htmlspecialchars($maskedEmail) . '</strong>') ?>
    </p>

    <?php if ($error): ?><div class="auth-error">⚠ <?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($info):  ?><div class="auth-info"><?= htmlspecialchars($info) ?></div><?php endif; ?>

    <form method="POST" action="verify.php<?= $lang !== 'es' ? '?lang='.$lang : '' ?>" id="verify-form">
      <div class="code-wrap" id="code-inputs">
        <?php for ($i = 1; $i <= 6; $i++): ?>
          <input class="code-digit" type="text" name="d<?= $i ?>" id="d<?= $i ?>"
                 maxlength="1" inputmode="numeric" pattern="[0-9]"
                 autocomplete="<?= $i === 1 ? 'one-time-code' : 'off' ?>"
                 <?= $i === 1 ? 'autofocus' : '' ?>/>
        <?php endfor; ?>
      </div>
      <input type="hidden" name="code" id="hidden-code"/>
      <button type="submit" class="auth-btn" id="verify-btn" disabled><?= t('verify_btn') ?></button>
    </form>

    <div class="resend-wrap">
      <?= t('verify_no_email') ?>
      <a href="verify.php?resend=1<?= $lang !== 'es' ? '&lang='.$lang : '' ?>"><?= t('verify_resend') ?></a>
      <span class="timer" id="countdown"></span>
    </div>
  </div>
</div>

<script>
// ── Hamburger ──
const hb=document.getElementById('hamburger'),nl=document.getElementById('nav-links');
if(hb&&nl){hb.addEventListener('click',()=>{hb.classList.toggle('open');nl.classList.toggle('open');});nl.querySelectorAll('.nav-link').forEach(l=>l.addEventListener('click',()=>{hb.classList.remove('open');nl.classList.remove('open');}));}

const digits = [1,2,3,4,5,6].map(i => document.getElementById('d'+i));
const btn    = document.getElementById('verify-btn');
const hidden = document.getElementById('hidden-code');

function updateBtn() {
  const full = digits.every(d => d.value.match(/^\d$/));
  btn.disabled = !full;
}

digits.forEach((inp, idx) => {
  inp.addEventListener('input', e => {
    const val = inp.value.replace(/\D/g,'');
    if (val.length > 1) {
      [...val].slice(0,6).forEach((ch, i) => {
        if (digits[i]) { digits[i].value = ch; digits[i].classList.add('filled'); }
      });
      digits[Math.min(val.length, 5)].focus();
      updateBtn();
      return;
    }
    inp.value = val;
    inp.classList.toggle('filled', val !== '');
    if (val && idx < 5) digits[idx+1].focus();
    updateBtn();
  });

  inp.addEventListener('keydown', e => {
    if (e.key === 'Backspace' && !inp.value && idx > 0) {
      digits[idx-1].value = '';
      digits[idx-1].classList.remove('filled');
      digits[idx-1].focus();
      updateBtn();
    }
  });

  inp.addEventListener('focus', () => inp.select());
});

document.getElementById('verify-form').addEventListener('submit', () => {
  hidden.value = digits.map(d => d.value).join('');
});

// Cuenta de 15 min 
const countEl = document.getElementById('countdown');
let secs = 15 * 60;
const timer = setInterval(() => {
  secs--;
  if (secs <= 0) { clearInterval(timer); countEl.textContent = '<?= addslashes(t('verify_expired_js')) ?>'; return; }
  const m = Math.floor(secs/60), s = secs%60;
  countEl.textContent = '<?= addslashes(t('verify_countdown')) ?>'.replace('%s', m + ':' + String(s).padStart(2,'0'));
}, 1000);
</script>
</body>
</html>
