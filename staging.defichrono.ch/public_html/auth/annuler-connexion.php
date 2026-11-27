<?php
declare(strict_types=1);
	require_once __DIR__ . "/../includes/Header.php";	
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

unset(
    $_SESSION['oidc_en_cours'],
    $_SESSION['openid_connect_state'],
    $_SESSION['openid_connect_code_verifier'],
    $_SESSION['destination_apres_login'],
    $_SESSION['origine_connexion']
);

session_write_close();

header('Location: /');
exit;?>