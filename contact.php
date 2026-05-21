<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
require_once 'rate_limit.php';
$page = 'contact';
requireLogin();

define('CONTACT_EMAIL', 'admin@elite-hack.com');

if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['csrf_contact']))
    $_SESSION['csrf_contact'] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION['csrf_contact'];

//  Obtener nombre y email real de la BD, si hay sesión activa claro 
$sessionUser = currentUser();
$autoName    = '';
$autoEmail   = '';
if ($sessionUser) {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$sessionUser['id']]);
    $row = $stmt->fetch();
    if ($row) {
        $autoName  = $row['username'];
        $autoEmail = $row['email'];
    }
}

function sanitizeHeader(string $v): string { return preg_replace('/[\r\n\t]/', '', $v); }

$success = false; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrfToken, $_POST['csrf_token'] ?? '')) {
        $error = t('contact_err_csrf');
    } elseif (!empty($_POST['website'])) {
        $success = true;
    } else {
        $name    = $autoName  ?: trim($_POST['name']    ?? '');
        $email   = $autoEmail ?: trim($_POST['email']   ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($name===''||$email===''||$subject===''||$message==='')  $error = t('contact_err_required');
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))          $error = t('contact_err_email');
        elseif (strlen($name)    > 80)                               $error = t('contact_err_name_long');
        elseif (strlen($subject) > 100)                              $error = t('contact_err_subj_long');
        elseif (strlen($message) < 10)                               $error = t('contact_err_short');
        elseif (strlen($message) > 3000)                             $error = t('contact_err_long');
        elseif (!verifyRecaptcha($_POST['g-recaptcha-response'] ?? '', 0.5, 'contact'))
                                                                     $error = 'Verificación de seguridad fallida. Por favor, inténtalo de nuevo.';
        elseif (($rlContact = checkRateLimit(getDB(), 'contact:' . getRealIp())) && $rlContact['blocked'])
                                                                     $error = '⛔ Demasiados mensajes. Vuelve en ' . formatRetryAfter($rlContact['retry_after']) . '.';
        else {
            recordAttempt(getDB(), 'contact:' . getRealIp()); // registrar envío
            $sn = sanitizeHeader($name); $se = sanitizeHeader($email); $ss = sanitizeHeader($subject);
            try {
                require_once __DIR__ . '/mailer.php';
                $mail = createMailer();
                $mail->addAddress(CONTACT_EMAIL);
                $mail->addReplyTo($se, $sn);
                $mail->Subject = '[ELITE HACK] ' . mb_substr($ss, 0, 100);
                $mail->isHTML(true);

                $content = '
                    <p style="margin:24px 0 20px;font-size:13px;color:#3a4a5c;letter-spacing:2px;text-transform:uppercase;">
                        // Nuevo mensaje de contacto
                    </p>
                    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">'
                    . emailRow('De',      $sn)
                    . emailRow('Email',   $se)
                    . emailRow('Asunto',  $ss)
                    . emailRow('Mensaje', $message) .
                    '</table>';

                $mail->Body    = emailTemplate('Contacto', $content);
                $mail->AltBody = "Nombre: {$sn}\nEmail: {$se}\nAsunto: {$ss}\n\n{$message}";
                $mail->send();
                $success = true;
                $_SESSION['csrf_contact'] = bin2hex(random_bytes(32));
            } catch (\Exception $e) {
                $error = t('contact_err_send');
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
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ELITE HACK — <?= t('contact_page_title') ?></title>
  <link rel="stylesheet" href="style.css"/>
  <style>
    @keyframes fadeUp{from{opacity:0;transform:translateY(24px);}to{opacity:1;transform:translateY(0);}}
    body{display:flex;flex-direction:column;min-height:100vh;}
    .contact-wrap{flex:1;display:flex;align-items:flex-start;justify-content:center;padding:48px 16px 64px;position:relative;z-index:1;}
    .contact-inner{display:grid;grid-template-columns:1fr 1.6fr;gap:32px;width:100%;max-width:860px;}
    .contact-info{border:1px solid var(--border);background:var(--surface);padding:32px;position:relative;animation:fadeUp .55s ease both;display:flex;flex-direction:column;gap:20px;}
    .contact-info::before{content:'';position:absolute;top:0;left:0;bottom:0;width:2px;background:linear-gradient(180deg,var(--green),var(--cyan));}
    .info-tag{font-size:10px;color:var(--green);letter-spacing:4px;text-transform:uppercase;}
    .info-title{font-family:var(--title);font-size:clamp(38px,6vw,56px);line-height:.95;letter-spacing:3px;background:linear-gradient(135deg,#fff,var(--cyan));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
    .info-desc{font-size:12px;color:var(--dim);line-height:1.8;}
    .info-divider{width:60px;height:1px;background:linear-gradient(90deg,var(--green),transparent);}
    .info-item{display:flex;flex-direction:column;gap:3px;}
    .info-item-label{font-size:9px;color:var(--dim);letter-spacing:3px;text-transform:uppercase;}
    .info-item-value{font-size:13px;color:var(--cyan);word-break:break-all;}
    .contact-box{border:1px solid var(--border);background:var(--surface);padding:36px;position:relative;animation:fadeUp .65s ease both;}
    .contact-box::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,var(--cyan),var(--green));}
    .box-sub{font-size:10px;color:var(--dim);letter-spacing:3px;text-transform:uppercase;margin-bottom:6px;}
    .box-title{font-family:var(--title);font-size:clamp(32px,5vw,44px);letter-spacing:3px;background:linear-gradient(135deg,#fff,var(--green));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;margin-bottom:24px;}
    .field{display:flex;flex-direction:column;gap:6px;margin-bottom:16px;}
    .field label{font-size:10px;color:var(--dim);letter-spacing:2px;text-transform:uppercase;}
    .field input,.field textarea{background:var(--bg);border:1px solid var(--border);color:var(--text);font-family:var(--mono);font-size:13px;padding:12px 14px;outline:none;transition:border-color .2s;width:100%;resize:vertical;}
    .field input::placeholder,.field textarea::placeholder{color:var(--dim);}
    .field input:focus,.field textarea:focus{border-color:rgba(0,207,255,.5);}
    .field-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
    .char-count{font-size:10px;color:var(--dim);text-align:right;margin-top:3px;}
    .char-count.warn{color:var(--yellow);} .char-count.over{color:var(--red);}
    .hp-field{display:none !important;visibility:hidden;}
    .contact-btn{width:100%;font-family:var(--display);font-size:12px;letter-spacing:3px;padding:13px;border:none;cursor:pointer;text-transform:uppercase;transition:all .2s;background:var(--green);color:#080b10;clip-path:polygon(10px 0%,100% 0%,calc(100% - 10px) 100%,0% 100%);margin-top:8px;}
    .contact-btn:hover{background:#fff;} .contact-btn:disabled{opacity:.5;cursor:not-allowed;}
    .msg-error{font-size:11px;color:var(--red);background:rgba(255,45,90,.08);border:1px solid rgba(255,45,90,.3);padding:10px 14px;margin-bottom:16px;}
    .msg-success{text-align:center;padding:40px 20px;display:flex;flex-direction:column;align-items:center;gap:16px;}
    .success-icon{font-size:48px;animation:fadeUp .5s ease both;}
    .success-title{font-family:var(--title);font-size:40px;letter-spacing:3px;color:var(--green);animation:fadeUp .6s ease both;}
    .success-text{font-size:12px;color:var(--dim);line-height:1.8;max-width:300px;animation:fadeUp .7s ease both;}
    .success-back{font-family:var(--display);font-size:11px;letter-spacing:2px;text-transform:uppercase;text-decoration:none;padding:10px 24px;border:1px solid var(--green);color:var(--green);transition:all .2s;margin-top:8px;animation:fadeUp .8s ease both;}
    .success-back:hover{background:rgba(0,255,159,.08);}
    .orb{position:fixed;width:500px;height:500px;border-radius:50%;background:radial-gradient(circle,rgba(0,207,255,.1) 0%,transparent 70%);top:50%;left:50%;transform:translate(-50%,-50%);pointer-events:none;z-index:0;animation:pulse 4s ease-in-out infinite;}
    @media(max-width:700px){.contact-inner{grid-template-columns:1fr;}.contact-info{order:2;}.contact-box{order:1;}.field-row{grid-template-columns:1fr;}.contact-btn{clip-path:none;}}
    .grecaptcha-badge{left:14px!important;right:auto!important;bottom:14px!important;}
  </style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="orb"></div>

<div class="contact-wrap">
  <div class="contact-inner">

    <aside class="contact-info">
      <div class="info-tag"><?= t('contact_tag') ?></div>
      <div class="info-title"><?= t('contact_info_title') ?></div>
      <p class="info-desc"><?= t('contact_info_desc') ?></p>
      <div class="info-divider"></div>
      <div class="info-item">
        <span class="info-item-label"><?= t('contact_email_label') ?></span>
        <span class="info-item-value"><?= CONTACT_EMAIL ?></span>
      </div>
      <div class="info-item">
        <span class="info-item-label"><?= t('contact_response_label') ?></span>
        <span class="info-item-value" style="color:var(--green);"><?= t('contact_response_time') ?></span>
      </div>
      <div class="info-item">
        <span class="info-item-label"><?= t('contact_bugs_label') ?></span>
        <span class="info-item-value" style="font-size:11px;color:var(--dim);"><?= t('contact_bugs_desc') ?></span>
      </div>
    </aside>

    <div class="contact-box">
      <div class="box-sub"><?= t('contact_form_sub') ?></div>
      <div class="box-title"><?= t('contact_form_title') ?></div>

      <?php if ($success): ?>
        <div class="msg-success">
          <div class="success-icon">✔</div>
          <div class="success-title"><?= t('contact_success_title') ?></div>
          <p class="success-text"><?= t('contact_success_text') ?></p>
          <a href="contact.php<?= $lang !== 'es' ? '?lang='.$lang : '' ?>" class="success-back"><?= t('contact_success_back') ?></a>
        </div>
      <?php else: ?>
        <?php if ($error): ?><div class="msg-error">⚠ <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form method="POST" action="contact.php<?= $lang !== 'es' ? '?lang='.$lang : '' ?>" id="contact-form" novalidate>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"/>
          <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response"/>
          <div class="hp-field" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"/></div>

          <div class="field-row">
            <div class="field">
              <label for="name"><?= t('contact_name') ?></label>
              <?php if ($autoName): ?>
                <input type="text" id="name" value="<?= htmlspecialchars($autoName) ?>" disabled style="opacity:.5;cursor:not-allowed;"/>
              <?php else: ?>
                <input type="text" id="name" name="name" placeholder="<?= htmlspecialchars(t('contact_name_ph')) ?>"
                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" maxlength="80" required/>
              <?php endif; ?>
            </div>
            <div class="field">
              <label for="email"><?= t('contact_email_label') ?></label>
              <?php if ($autoEmail): ?>
                <input type="email" id="email" value="<?= htmlspecialchars($autoEmail) ?>" disabled style="opacity:.5;cursor:not-allowed;"/>
              <?php else: ?>
                <input type="email" id="email" name="email" placeholder="<?= htmlspecialchars(t('contact_email_ph')) ?>"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" maxlength="120" required/>
              <?php endif; ?>
            </div>
          </div>

          <div class="field">
            <label for="subject"><?= t('contact_subject') ?></label>
            <input type="text" id="subject" name="subject" placeholder="<?= htmlspecialchars(t('contact_subject_ph')) ?>"
                   value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" maxlength="100" required/>
          </div>

          <div class="field">
            <label for="message"><?= t('contact_message') ?></label>
            <textarea id="message" name="message" rows="7"
                      placeholder="<?= htmlspecialchars(t('contact_message_ph')) ?>"
                      maxlength="3000" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
            <span class="char-count" id="char-count">0 / 3000</span>
          </div>

          <button type="submit" class="contact-btn" id="submit-btn"
                  data-send="<?= htmlspecialchars(t('contact_submit')) ?>"
                  data-sending="<?= htmlspecialchars(t('contact_sending')) ?>">
            <?= t('contact_submit') ?>
          </button>
        </form>
      <?php endif; ?>
    </div>

  </div>
</div>

<script src="https://www.google.com/recaptcha/api.js?render=<?= RECAPTCHA_SITE_KEY ?>"></script>
<script>
const hb=document.getElementById('hamburger'),nl=document.getElementById('nav-links');
hb.addEventListener('click',()=>{hb.classList.toggle('open');nl.classList.toggle('open');});
nl.querySelectorAll('.nav-link').forEach(l=>l.addEventListener('click',()=>{hb.classList.remove('open');nl.classList.remove('open');}));
const ta=document.getElementById('message'),cc=document.getElementById('char-count');
if(ta&&cc){const u=()=>{const n=ta.value.length;cc.textContent=n+' / 3000';cc.className='char-count'+(n>2700?' warn':'')+(n>3000?' over':'');};ta.addEventListener('input',u);u();}

// reCAPTCHA v3 —>> obtiene el token antes de enviar el formulario
const form=document.getElementById('contact-form'),btn=document.getElementById('submit-btn');
if(form&&btn){
  form.addEventListener('submit',function(e){
    e.preventDefault();
    btn.disabled=true; btn.textContent=btn.dataset.sending;
    grecaptcha.ready(function(){
      grecaptcha.execute('<?= RECAPTCHA_SITE_KEY ?>',{action:'contact'}).then(function(token){
        document.getElementById('g-recaptcha-response').value=token;
        form.submit();
      });
    });
  });
}
</script>
</body>
</html>
