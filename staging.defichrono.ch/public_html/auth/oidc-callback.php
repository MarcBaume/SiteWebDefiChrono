<?php
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

error_log(
    'OIDC CALLBACK session=' . session_id() .
    ' cookie=' . (isset($_COOKIE[session_name()]) ? 'OUI' : 'NON') .
    ' verifier=' . (isset($_SESSION['openid_connect_code_verifier']) ? 'PRESENT' : 'ABSENT')
);
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2));
$dotenv->load();

$clientId = $_ENV['KEYCLOAK_CLIENT_ID'] ?? '';
$clientSecret = $_ENV['KEYCLOAK_CLIENT_SECRET'] ?? '';

if ($clientId === '' || $clientSecret === '') {
    http_response_code(500);
    exit('Configuration OIDC manquante.');
}

if (!isset($_GET['code'], $_GET['state'])) {
    http_response_code(400);
    exit('Réponse d’authentification invalide.');
}

try {
    $oidc = new Jumbojett\OpenIDConnectClient(
        'https://auth.defichrono.ch/realms/loginDefiChrono',
        $clientId,
        $clientSecret
    );

    $oidc->setRedirectURL(
        'https://defichrono.ch/auth/oidc-callback.php'
    );

    $oidc->addScope(['openid', 'profile', 'email']);
    $oidc->setCodeChallengeMethod('S256');


    if (!isset($_SESSION['openid_connect_code_verifier'])) {
        throw new RuntimeException('Verifier PKCE absent de la session.');
    }
    
    if (!$oidc->authenticate()) {
        throw new RuntimeException('Authentification incomplète.');
    }

    $sub = $oidc->getVerifiedClaims('sub');
    $login = $oidc->getVerifiedClaims('preferred_username');

    if (!is_string($sub) || $sub === '') {
        throw new RuntimeException('Identifiant Keycloak absent.');
    }

    if (!is_string($login) || $login === '') {
        throw new RuntimeException('Nom utilisateur Keycloak absent.');
    }

    session_regenerate_id(true);

    // L'authentification PKCE est terminée
unset(
    $_SESSION['openid_connect_code_verifier'],
    $_SESSION['oidc_en_cours']
);
    $_SESSION['oidc_pending'] = [
        'sub' => $sub,
        'email' => $oidc->getVerifiedClaims('email'),
        'preferred_username' => $oidc->getVerifiedClaims('preferred_username'),
        'id_token' => $oidc->getIdToken()
    ];

    header('Location: /auth/auth.php');
exit;


} catch (Throwable $e) {
unset(
    $_SESSION['oidc_pending'],
    $_SESSION['oidc_en_cours'],
    $_SESSION['destination_apres_login'],
    $_SESSION['openid_connect_code_verifier']
);

session_write_close();

http_response_code(401);
exit('Impossible de terminer la connexion. Veuillez réessayer.');
}
