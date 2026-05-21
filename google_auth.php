<?php


require_once 'auth.php';
require_once dirname(__DIR__) . '/config.php';

// Si ya está logueado no tiene sentido estar aquí
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Generamos un token aleatorio (state) para prevenir ataques CSRF en el flujo OAuth.
// Lo guardamos en sesión y lo verificamos cuando Google nos devuelva al callback.
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

// Parámetros que enviamos a Google
$params = http_build_query([
    'client_id'     => GOOGLE_CLIENT_ID,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',       
    'scope'         => 'openid email profile', 
    'access_type'   => 'online',
    'state'         => $state,
    'prompt'        => 'select_account', 
]);

// Redirigir al usuario a la pantalla de Google
header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
exit;
