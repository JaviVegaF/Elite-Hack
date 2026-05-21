<?php


require_once 'auth.php';
require_once 'db.php';
require_once dirname(__DIR__) . '/config.php';


$receivedState = $_GET['state'] ?? '';
$expectedState = $_SESSION['oauth_state'] ?? '';

if ($receivedState === '' || $receivedState !== $expectedState) {
    header('Location: login.php?error=oauth_state');
    exit;
}
unset($_SESSION['oauth_state']); 

if (isset($_GET['error'])) {
    header('Location: login.php?error=google_cancel');
    exit;
}

$code = $_GET['code'] ?? '';
if ($code === '') {
    header('Location: login.php?error=google_nocode');
    exit;
}


$tokenResp = @file_get_contents(
    'https://oauth2.googleapis.com/token',
    false,
    stream_context_create(['http' => [
        'method'  => 'POST',
        'header'  => 'Content-Type: application/x-www-form-urlencoded',
        'content' => http_build_query([
            'code'          => $code,
            'client_id'     => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri'  => GOOGLE_REDIRECT_URI,
            'grant_type'    => 'authorization_code',
        ]),
        'timeout' => 10,
    ]])
);

if ($tokenResp === false) {
    header('Location: login.php?error=google_token');
    exit;
}

$tokenData = json_decode($tokenResp, true);

if (empty($tokenData['access_token'])) {
    error_log('[Google OAuth] Error en token: ' . $tokenResp);
    header('Location: login.php?error=google_token');
    exit;
}

$userResp = @file_get_contents(
    'https://www.googleapis.com/oauth2/v3/userinfo',
    false,
    stream_context_create(['http' => [
        'header'  => 'Authorization: Bearer ' . $tokenData['access_token'],
        'timeout' => 10,
    ]])
);

if ($userResp === false) {
    header('Location: login.php?error=google_userinfo');
    exit;
}

$gUser = json_decode($userResp, true);

// Datos que nos devuelve Google
$googleId = $gUser['sub']            ?? ''; // ID único de Google
$email    = $gUser['email']          ?? '';
$name     = $gUser['name']           ?? '';
$verified = $gUser['email_verified'] ?? false;

if ($email === '' || !$verified) {
    header('Location: login.php?error=google_email');
    exit;
}

$pdo = getDB();

$stmt = $pdo->prepare("SELECT id, username, avatar FROM users WHERE google_id = ? LIMIT 1");
$stmt->execute([$googleId]);
$user = $stmt->fetch();

// Si no encontramos por google_id, buscamos por email
if (!$user) {
    $stmt = $pdo->prepare("SELECT id, username, avatar, google_id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Ya tenía cuenta normal → vinculamos su google_id para el futuro
        $pdo->prepare("UPDATE users SET google_id = ? WHERE id = ?")
            ->execute([$googleId, $user['id']]);
    }
}

if ($user) {
    //  Usuario existente → pues login directo 
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['avatar']   = $user['avatar'];
    header('Location: index.php');
    exit;
}


$base     = preg_replace('/[^a-zA-Z0-9_]/', '', str_replace(' ', '_', $name));
$base     = $base !== '' ? strtolower($base) : 'user';
$base     = substr($base, 0, 24); // máx 24 para dejar margen a sufijo
$username = $base;

// Si el username ya existe, añado un número hasta encontrar uno libre
$attempt = 1;
while (true) {
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $check->execute([$username]);
    if (!$check->fetch()) break; // libre → salimos
    $username = $base . $attempt++;
    if ($attempt > 999) { // salvaguarda extrema
        $username = $base . bin2hex(random_bytes(3));
        break;
    }
}

$avatars = ['🦊','🐺','🦅','🐍','🕷','🐉','👾','🤖','🦁','🐯'];
$avatar  = $avatars[array_rand($avatars)];


$pdo->prepare("
    INSERT INTO users (username, email, password_hash, avatar, is_verified, google_id)
    VALUES (?, ?, '', ?, 1, ?)
")->execute([$username, $email, $avatar, $googleId]);

$newId = (int)$pdo->lastInsertId();

$_SESSION['user_id']  = $newId;
$_SESSION['username'] = $username;
$_SESSION['avatar']   = $avatar;

header('Location: index.php');
exit;
