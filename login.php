<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
require_once 'rate_limit.php';
$page = 'login';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error   = '';
$success = '';

// Mensaje de éxito tras verificación de email
if (!empty($_SESSION['reg_verified'])) {
    $success = '✓ Email verificado correctamente. Ya puedes iniciar sesión.';
    unset($_SESSION['reg_verified']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = t('login_empty');
    } else {
        //  reCAPTCHA v3 
        $recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
        if (!verifyRecaptcha($recaptchaToken, 0.5, 'login')) {
            $error = 'Verificación de seguridad fallida. Por favor, inténtalo de nuevo.';
        } else {
        $pdo = getDB();

        //  Rate limiting: 10 intentos por IP al día 
        $rlKey = 'login:' . getRealIp();
        $rl    = checkRateLimit($pdo, $rlKey);
        if ($rl['blocked']) {
            $error = '⛔ Demasiados intentos. Vuelve en ' . formatRetryAfter($rl['retry_after']) . '.';
        } else {
            recordAttempt($pdo, $rlKey);
            $stmt = $pdo->prepare("SELECT id, username, avatar, password_hash, is_verified
                               FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {

            //  Comprobar si la cuenta está verificada o que pasa aquí
            if (!(int)$user['is_verified']) {
                // Redirigir a la verificación si tiene código pendiente
                $hasCode = $pdo->prepare("SELECT user_id FROM email_verifications WHERE user_id = ? LIMIT 1");
                $hasCode->execute([$user['id']]);

                if ($hasCode->fetch()) {
                    // Tiene código pendiente: restaurar sesión de verificación
                    $_SESSION['pending_verify'] = [
                        'user_id'  => $user['id'],
                        'email'    => $user['email'] ?? '',
                        'username' => $user['username'],
                    ];
                    header('Location: verify.php' . ($lang !== 'es' ? '?lang='.$lang : ''));
                    exit;
                } else {
                    $error = 'Tu cuenta aún no está verificada. Revisa tu correo o '
                           . '<a href="register.php" style="color:var(--cyan)">regístrate de nuevo</a>.';
                }
            } else {
                //  Looogin correcto.
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['avatar']   = $user['avatar'];
                header('Location: index.php');
                exit;
            }
            } else {
                $error = t('login_error');
            }
        } 
        } 
    }
}


?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <link rel="icon" type="image/png" sizes="32x32" href="image/favicon_io/32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="image/favicon_io/16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="image/favicon_io/apple-touch-icon.png">
    <link rel="manifest" href="image/favicon_io/site.webmanifest">
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>ELITE HACK — <?= t('login_title') ?></title>
    <link rel="stylesheet" href="style.css"/>
    <style>
    @keyframes fadeUp{from{opacity:0;transform:translateY(24px);}to{opacity:1;transform:translateY(0);}}
    body{display:flex;flex-direction:column;min-height:100vh;}
    .auth-wrap{flex:1;display:flex;align-items:center;justify-content:center;padding:40px 16px;position:relative;z-index:1;}
    .auth-box{width:100%;max-width:400px;border:1px solid var(--border);background:var(--surface);padding:36px;animation:fadeUp .6s ease both;position:relative;}
    .auth-box::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,var(--green),var(--cyan));}
    .auth-sub{font-size:10px;color:var(--dim);letter-spacing:3px;text-transform:uppercase;margin-bottom:6px;}
    .auth-title{font-family:var(--title);font-size:clamp(40px,8vw,60px);line-height:1;letter-spacing:3px;background:linear-gradient(135deg,#fff,var(--green));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;margin-bottom:28px;}
    .field{display:flex;flex-direction:column;gap:6px;margin-bottom:16px;}
    .field label{font-size:10px;color:var(--dim);letter-spacing:2px;text-transform:uppercase;}
    .field input{background:var(--bg);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:13px;padding:12px 14px;outline:none;transition:border-color .2s;width:100%;}
    .field input::placeholder{color:var(--dim);}
    .field input:focus{border-color:rgba(0,207,255,.5);}
    .auth-btn{width:100%;font-family:var(--display);font-size:12px;letter-spacing:3px;padding:13px;border:none;cursor:pointer;text-transform:uppercase;transition:all .2s;background:var(--green);color:#080b10;clip-path:polygon(10px 0%,100% 0%,calc(100% - 10px) 100%,0% 100%);margin-top:8px;}
    .auth-btn:hover{background:#fff;}
    .auth-error{font-size:11px;color:var(--red);background:rgba(255,45,90,.08);border:1px solid rgba(255,45,90,.3);padding:10px 14px;margin-bottom:16px;text-align:center;}
    .auth-success{font-size:11px;color:var(--green);background:rgba(0,255,159,.08);border:1px solid rgba(0,255,159,.3);padding:10px 14px;margin-bottom:16px;text-align:center;}
    .auth-footer{text-align:center;font-size:11px;color:var(--dim);margin-top:20px;}
    .auth-footer a{color:var(--cyan);text-decoration:none;}
    .auth-footer a:hover{text-decoration:underline;}
    .orb{position:fixed;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(0,255,159,.1) 0%,transparent 70%);top:50%;left:50%;transform:translate(-50%,-50%);pointer-events:none;z-index:0;animation:pulse 4s ease-in-out infinite;}
    @media(max-width:480px){.auth-btn{clip-path:none;}}
    .grecaptcha-badge{left:14px!important;right:auto!important;bottom:14px!important;}
    .google-divider{display:flex;align-items:center;gap:10px;margin:18px 0 14px;}
    .google-divider-line{flex:1;height:1px;background:var(--border);}
    .google-divider-text{font-size:9px;color:var(--dim);letter-spacing:2px;white-space:nowrap;}
    .google-btn{display:flex;align-items:center;justify-content:center;gap:10px;width:100%;padding:12px;border:1px solid var(--border);background:transparent;color:var(--text);text-decoration:none;font-family:var(--mono);font-size:12px;letter-spacing:1px;transition:border-color .25s,background .25s;box-sizing:border-box;}
    .google-btn:hover{border-color:rgba(0,207,255,.5);background:rgba(0,207,255,.05);}
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="orb"></div>
<div class="auth-wrap">
  <div class="auth-box">
    <div class="auth-sub"><?= t('login_sub') ?></div>
    <div class="auth-title"><?= t('login_title') ?></div>

    <?php if ($success): ?><div class="auth-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="auth-error"><?= $error /* puede contener HTML del link */ ?></div><?php endif; ?>

    <form method="POST" action="login.php<?= $lang !== 'es' ? '?lang='.$lang : '' ?>" id="login-form">
      <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response">
      <div class="field">
        <label><?= t('login_user') ?></label>
        <input type="text" name="username" placeholder="h4ck3r" autocomplete="username"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required/>
      </div>
      <div class="field">
        <label><?= t('login_pass') ?></label>
        <input type="password" name="password" placeholder="••••••••" autocomplete="current-password" required/>
      </div>
      <button type="submit" class="auth-btn"><?= t('login_btn') ?></button>
    </form>

    <div class="google-divider">
      <span class="google-divider-line"></span>
      <span class="google-divider-text">O CONTINÚA CON</span>
      <span class="google-divider-line"></span>
    </div>

    <a href="google_auth.php<?= $lang !== 'es' ? '?lang='.$lang : '' ?>" class="google-btn">
      <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.08 17.74 9.5 24 9.5z"/>
        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-3.58-13.46-8.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
      </svg>
      Google
    </a>

    <div class="auth-footer">
      <?= t('login_no_account') ?>
      <a href="register.php<?= $lang !== 'es' ? '?lang='.$lang : '' ?>"><?= t('login_register') ?></a>
    </div>
  </div>
</div>
<script src="https://www.google.com/recaptcha/api.js?render=<?= RECAPTCHA_SITE_KEY ?>"></script>
<script>
const hb=document.getElementById('hamburger'),nl=document.getElementById('nav-links');
hb.addEventListener('click',()=>{hb.classList.toggle('open');nl.classList.toggle('open');});
nl.querySelectorAll('.nav-link').forEach(l=>l.addEventListener('click',()=>{hb.classList.remove('open');nl.classList.remove('open');}));

// reCAPTCHA v3 — intercepta el submit, obtiene el token y luego envía
document.getElementById('login-form').addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  grecaptcha.ready(function() {
    grecaptcha.execute('<?= RECAPTCHA_SITE_KEY ?>', {action: 'login'}).then(function(token) {
      document.getElementById('g-recaptcha-response').value = token;
      form.submit();
    });
  });
});
</script>
</body>
</html>
