<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
require_once 'helpers.php';
require_once 'rate_limit.php';
$page = 'login';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error   = '';
$avatars = ['🦊','🐺','🦅','🐍','🕷','🐉','👾','🤖','🦁','🐯'];

//Esyta es la función que envía el email de verificación 
function sendVerificationEmail(string $email, string $username, string $code): bool {
    try {
        require_once __DIR__ . '/mailer.php';
        $mail = createMailer();
        $mail->addAddress($email, $username);
        $mail->Subject = '[ELITE HACK] Tu código de verificación: ' . $code;
        $mail->isHTML(true);

        $safeUser = htmlspecialchars($username);
        $content  = '
            <p style="margin:24px 0 8px;font-size:13px;color:#c8d8e8;line-height:1.7;">
                Hola <span style="color:#00cfff;">' . $safeUser . '</span>,
            </p>
            <p style="margin:0 0 4px;font-size:13px;color:#3a4a5c;line-height:1.7;">
                Tu código de verificación es:
            </p>'
            . emailCode($code) .
            '<p style="margin:0;font-size:12px;color:#3a4a5c;line-height:1.7;">
                Caduca en <span style="color:#ffcc00;">15 minutos</span>.
                Si no has creado esta cuenta, puedes ignorar este mensaje.
            </p>';

        $mail->Body    = emailTemplate('Verificación de cuenta', $content, 'No respondas a este correo — es automático.');
        $mail->AltBody = "Hola {$username},\n\nTu código de verificación es: {$code}\n\nCaduca en 15 minutos.\n\n— ELITE HACK";
        $mail->send();
        return true;
    } catch (\Exception $e) {
        return false;
    }
}

//  Función que geolocaliza con la IP 
function getGeoData(string $ip): array {
    if (in_array($ip, ['127.0.0.1','::1']) || str_starts_with($ip, '192.168.') || str_starts_with($ip, '10.')) {
        return ['country' => 'Local', 'countryCode' => '--', 'city' => 'Localhost'];
    }
    try {
        $ctx  = stream_context_create(['http' => ['timeout' => 3]]);
        $json = @file_get_contents("http://ip-api.com/json/{$ip}?fields=country,countryCode,city", false, $ctx);
        if ($json) {
            $data = json_decode($json, true);
            if (($data['status'] ?? '') !== 'fail') return $data;
        }
    } catch (Exception $e) {}
    return ['country' => 'Unknown', 'countryCode' => '??', 'city' => ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $pass     = $_POST['password']  ?? '';
    $pass2    = $_POST['password2'] ?? '';

    if ($username === '' || $email === '' || $pass === '') {
        $error = t('login_empty');
    } elseif (strlen($username) < 3 || strlen($username) > 32) {
        $error = 'El nombre de usuario debe tener entre 3 y 32 caracteres.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El email no es válido.';
    } elseif ($pass !== $pass2) {
        $error = t('reg_err_match');
    } elseif (($passErr = validatePassword($pass)) !== null) {
        $error = $passErr;
    } elseif (!verifyRecaptcha($_POST['g-recaptcha-response'] ?? '', 0.5, 'register')) {
        $error = 'Verificación de seguridad fallida. Por favor, inténtalo de nuevo.';
    } else {
        $pdo   = getDB();

        //  El Rate Limiting 
        $rlKey = 'register:' . getRealIp();
        $rl    = checkRateLimit($pdo, $rlKey);
        if ($rl['blocked']) {
            $error = '⛔ Demasiados intentos. Vuelve en ' . formatRetryAfter($rl['retry_after']) . '.';
        } elseif (usernameExists($pdo, $username)) {
            $error = t('reg_err_user');
        } elseif (emailExists($pdo, $email)) {
            $error = t('reg_err_email');
        } else {
            //  Crear usuario con is_verified = 0 
            recordAttempt($pdo, $rlKey); // registrar que el intento ha sdo válido
            $avatar = $avatars[array_rand($avatars)];
            $hash   = password_hash($pass, PASSWORD_DEFAULT);

            $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']
                  ?? $_SERVER['HTTP_X_REAL_IP']
                  ?? $_SERVER['REMOTE_ADDR']
                  ?? '0.0.0.0')[0]);
            $geo = getGeoData($ip);

            $pdo->prepare("INSERT INTO users
                (username, email, password_hash, avatar, is_verified,
                 register_ip, register_country, country_code, register_city)
                VALUES (?,?,?,?,0,?,?,?,?)")
                ->execute([$username, $email, $hash, $avatar,
                           $ip,
                           $geo['country']     ?? 'Unknown',
                           $geo['countryCode'] ?? '??',
                           $geo['city']        ?? '']);

            $userId = (int)$pdo->lastInsertId();

            //  Generar el código de 6 dígitos 
            $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $pdo->prepare("DELETE FROM email_verifications WHERE user_id = ?")
                ->execute([$userId]);

            // Guardar el código 
            $pdo->prepare("INSERT INTO email_verifications (user_id, code, expires_at)
                           VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))")
                ->execute([$userId, $code]);

            //  Enviar el mail 
            sendVerificationEmail($email, $username, $code);

            $_SESSION['pending_verify'] = [
                'user_id'  => $userId,
                'email'    => $email,   
                'username' => $username,
            ];

            header('Location: verify.php' . ($lang !== 'es' ? '?lang='.$lang : ''));
            exit;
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
    <title>ELITE HACK — <?= t('reg_title') ?></title>
    <link rel="stylesheet" href="style.css"/>
    <style>
    @keyframes fadeUp{from{opacity:0;transform:translateY(24px);}to{opacity:1;transform:translateY(0);}}
    body{display:flex;flex-direction:column;min-height:100vh;}
    .auth-wrap{flex:1;display:flex;align-items:center;justify-content:center;padding:40px 16px;position:relative;z-index:1;}
    .auth-box{width:100%;max-width:420px;border:1px solid var(--border);background:var(--surface);padding:36px;animation:fadeUp .6s ease both;position:relative;}
    .auth-box::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,var(--cyan),var(--green));}
    .auth-sub{font-size:10px;color:var(--dim);letter-spacing:3px;text-transform:uppercase;margin-bottom:6px;}
    .auth-title{font-family:var(--title);font-size:clamp(36px,7vw,56px);line-height:1;letter-spacing:3px;background:linear-gradient(135deg,#fff,var(--cyan));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;margin-bottom:24px;}
    .field{display:flex;flex-direction:column;gap:6px;margin-bottom:14px;}
    .field label{font-size:10px;color:var(--dim);letter-spacing:2px;text-transform:uppercase;}
    .field input{background:var(--bg);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:13px;padding:12px 14px;outline:none;transition:border-color .2s;width:100%;}
    .field input::placeholder{color:var(--dim);}
    .field input:focus{border-color:rgba(0,207,255,.5);}
    .pass-hint{font-size:9px;color:var(--dim);letter-spacing:.5px;margin-top:4px;line-height:1.5;}
    .strength-bar{display:flex;gap:3px;margin-top:6px;}
    .sb-seg{flex:1;height:3px;border-radius:2px;background:var(--border);transition:background .3s;}
    .strength-label{font-size:9px;color:var(--dim);margin-top:4px;letter-spacing:1px;}
    .auth-btn{width:100%;font-family:var(--display);font-size:12px;letter-spacing:3px;padding:13px;border:none;cursor:pointer;text-transform:uppercase;transition:all .2s;background:var(--cyan);color:#080b10;clip-path:polygon(10px 0%,100% 0%,calc(100% - 10px) 100%,0% 100%);margin-top:8px;}
    .auth-btn:hover{background:#fff;}
    .auth-error{font-size:11px;color:var(--red);background:rgba(255,45,90,.08);border:1px solid rgba(255,45,90,.3);padding:10px 14px;margin-bottom:14px;text-align:center;}
    .auth-footer{text-align:center;font-size:11px;color:var(--dim);margin-top:20px;}
    .auth-footer a{color:var(--green);text-decoration:none;}
    .auth-footer a:hover{text-decoration:underline;}
    .orb{position:fixed;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(0,207,255,.1) 0%,transparent 70%);top:50%;left:50%;transform:translate(-50%,-50%);pointer-events:none;z-index:0;animation:pulse 4s ease-in-out infinite;}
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
    <div class="auth-sub"><?= t('reg_sub') ?></div>
    <div class="auth-title"><?= t('reg_title') ?></div>

    <?php if ($error): ?><div class="auth-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST" action="register.php<?= $lang !== 'es' ? '?lang='.$lang : '' ?>" id="register-form">
      <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response">
      <div class="field">
        <label><?= t('reg_user') ?></label>
        <input type="text" name="username" placeholder="h4ck3r_x" autocomplete="username"
               minlength="3" maxlength="32"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required/>
      </div>
      <div class="field">
        <label><?= t('reg_email') ?></label>
        <input type="email" name="email" placeholder="user@domain.com" autocomplete="email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required/>
      </div>
      <div class="field">
        <label><?= t('reg_pass') ?></label>
        <input type="password" name="password" id="reg-pass" placeholder="••••••••"
               autocomplete="new-password" required/>
        <div class="strength-bar" id="sbar">
          <div class="sb-seg" id="s1"></div><div class="sb-seg" id="s2"></div>
          <div class="sb-seg" id="s3"></div><div class="sb-seg" id="s4"></div>
          <div class="sb-seg" id="s5"></div>
        </div>
        <div class="strength-label" id="slabel"></div>
        <div class="pass-hint"><?= t('pass_hint') ?></div>
      </div>
      <div class="field">
        <label><?= t('reg_pass2') ?></label>
        <input type="password" name="password2" placeholder="••••••••"
               autocomplete="new-password" required/>
      </div>
      <button type="submit" class="auth-btn"><?= t('reg_btn') ?></button>
    </form>

    <div class="google-divider">
      <span class="google-divider-line"></span>
      <span class="google-divider-text">O REGÍSTRATE CON</span>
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
      <?= t('reg_have_account') ?>
      <a href="login.php<?= $lang !== 'es' ? '?lang='.$lang : '' ?>"><?= t('reg_login') ?></a>
    </div>
  </div>
</div>
<script src="https://www.google.com/recaptcha/api.js?render=<?= RECAPTCHA_SITE_KEY ?>"></script>
<script>
const hb=document.getElementById('hamburger'),nl=document.getElementById('nav-links');
if(hb&&nl){hb.addEventListener('click',()=>{hb.classList.toggle('open');nl.classList.toggle('open');});nl.querySelectorAll('.nav-link').forEach(l=>l.addEventListener('click',()=>{hb.classList.remove('open');nl.classList.remove('open');}));}
const inp=document.getElementById('reg-pass');
const segs=[document.getElementById('s1'),document.getElementById('s2'),document.getElementById('s3'),document.getElementById('s4'),document.getElementById('s5')];
const slabel=document.getElementById('slabel');
const levels=[{color:'var(--red)',label:'Muy débil'},{color:'#ff7a00',label:'Débil'},{color:'var(--yellow)',label:'Regular'},{color:'var(--cyan)',label:'Fuerte'},{color:'var(--green)',label:'Muy fuerte'}];
if(inp){inp.addEventListener('input',()=>{const v=inp.value;let s=0;if(v.length>=8)s++;if(/[A-Z]/.test(v))s++;if(/[a-z]/.test(v))s++;if(/[0-9]/.test(v))s++;if(/[\W_]/.test(v))s++;segs.forEach((sg,i)=>{sg.style.background=i<s?levels[s-1].color:'var(--border)';});slabel.textContent=v.length>0?levels[s>0?s-1:0].label:'';slabel.style.color=v.length>0?levels[s>0?s-1:0].color:'var(--dim)';});}

// reCAPTCHA v3 — intercepta el submit, obtiene el token y luego envía
document.getElementById('register-form').addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  grecaptcha.ready(function() {
    grecaptcha.execute('<?= RECAPTCHA_SITE_KEY ?>', {action: 'register'}).then(function(token) {
      document.getElementById('g-recaptcha-response').value = token;
      form.submit();
    });
  });
});
</script>
</body>
</html>
