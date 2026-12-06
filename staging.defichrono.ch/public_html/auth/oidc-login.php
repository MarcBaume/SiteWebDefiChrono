<?php
declare(strict_types=1);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();
// Protection contre plusieurs connexions simultanées
$now = time();
$lock = $_SESSION['oidc_en_cours'] ?? null;

// Durée maximale du verrou : 10 minutes
$dureeVerrou = 600;

if (
    is_array($lock) &&
    isset($lock['started_at']) &&
    ($now - (int)$lock['started_at']) < $dureeVerrou
) {
    http_response_code(409);
    	require_once __DIR__ . "/../includes/Header.php";	
exit(
    'Une connexion est déjà en cours.<br>' .
    'Fermez la page de connexion déjà ouverte, puis ' .
    '<a href="/auth/annuler-connexion.php">cliquez ici pour recommencer</a>.'
);
}

// Nouvelle authentification
$_SESSION['oidc_en_cours'] = [
    'started_at' => $now
];
// Destination après connexion
if (
    ($_GET['destination'] ?? '') === 'formulaire' &&
    isset($_GET['IdRace']) &&
    filter_var($_GET['IdRace'], FILTER_VALIDATE_INT) !== false
) {
    $_SESSION['destination_apres_login'] = [
        'type' => 'formulaire',
        'IdRace' => (int) $_GET['IdRace']
    ];
} else {
    $_SESSION['destination_apres_login'] = [
        'type' => 'member'
    ];
}

$origine = $_GET['origine'] ?? 'member';

if (!in_array($origine, ['member', 'formulaire'], true)) {
    $origine = 'member';
}

$_SESSION['origine_connexion'] = $origine;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2));
$dotenv->load();

$clientId = $_ENV['KEYCLOAK_CLIENT_ID'] ?? '';
$clientSecret = $_ENV['KEYCLOAK_CLIENT_SECRET'] ?? '';


if ($clientId === '' || $clientSecret === '') {
    unset($_SESSION['oidc_en_cours']);
    session_write_close();

    http_response_code(500);
    exit('Configuration OIDC manquante.');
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
// Trace avant le lancement de l'authentification
error_log(
    'OIDC START - session=' . session_id() .
    ' - cookie=' . (isset($_COOKIE[session_name()]) ? 'OUI' : 'NON')
);

$oidc->authenticate();
} catch (Throwable $e) {
    error_log('OIDC START ERROR : ' . $e->getMessage());

    if (session_status() === PHP_SESSION_ACTIVE) {
        unset($_SESSION['oidc_en_cours']);
        session_write_close();
    }

    http_response_code(500);
    exit('Impossible de démarrer la connexion. Veuillez réessayer.');
}