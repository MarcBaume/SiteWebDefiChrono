<?php
declare(strict_types=1);

/*
 * Import des anciens membres DefiChrono dans Keycloak.
 *
 * Exécution :
 *   php import-keycloak.php
 *       Simulation (par défaut)
 *
 *   php import-keycloak.php --apply
 *       Importation réelle
 *
 * Exécution CLI uniquement.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Accès interdit.');
}

require_once __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

require_once __DIR__ . '/public_html/includes/MysqlConnect.php';

if (!isset($pdo) || !$pdo instanceof PDO) {
    exit("Connexion MySQL introuvable.\n");
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function envValue(string $name): string
{
    return trim((string) ($_ENV[$name] ?? ''));
}

$baseUrl = rtrim(envValue('KEYCLOAK_URL'), '/');
$realm = envValue('KEYCLOAK_REALM');
$clientId = envValue('KEYCLOAK_ADMIN_CLIENT_ID');
$clientSecret = envValue('KEYCLOAK_ADMIN_CLIENT_SECRET');

if (!$baseUrl || !$realm || !$clientId || !$clientSecret) {
    exit("Configuration Keycloak incomplète dans .env\n");
}

$apply = in_array('--apply', $argv, true);

echo $apply
    ? "MODE IMPORTATION REELLE\n"
    : "MODE SIMULATION - aucune modification\n";

function httpRequest(
    string $method,
    string $url,
    array $headers = [],
    ?string $body = null
): array {
    $responseHeaders = [];

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$responseHeaders) {
            $length = strlen($line);
            $parts = explode(':', $line, 2);

            if (count($parts) === 2) {
                $responseHeaders[strtolower(trim($parts[0]))]
                    = trim($parts[1]);
            }

            return $length;
        }
    ]);

    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException($error);
    }

    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'status' => $status,
        'body' => $response,
        'headers' => $responseHeaders
    ];
}

function getAdminToken(): string
{
    global $baseUrl, $realm, $clientId, $clientSecret;

    $url = $baseUrl . '/realms/' . rawurlencode($realm)
        . '/protocol/openid-connect/token';

    $result = httpRequest(
        'POST',
        $url,
        ['Content-Type: application/x-www-form-urlencoded'],
        http_build_query([
            'grant_type' => 'client_credentials',
            'client_id' => $clientId,
            'client_secret' => $clientSecret
        ])
    );

    $data = json_decode($result['body'], true);

    if ($result['status'] !== 200 || empty($data['access_token'])) {
        throw new RuntimeException(
            'Impossible d’obtenir le token administrateur Keycloak.'
        );
    }

    return $data['access_token'];
}

function keycloakApi(
    string $method,
    string $path,
    string $token,
    ?array $data = null
): array {
    global $baseUrl, $realm;

    $url = $baseUrl . '/admin/realms/'
        . rawurlencode($realm) . $path;

    $headers = [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json'
    ];

    return httpRequest(
        $method,
        $url,
        $headers,
        $data !== null ? json_encode($data, JSON_THROW_ON_ERROR) : null
    );
}

function findKeycloakUser(string $email, string $token): ?array
{
    $path = '/users?' . http_build_query([
        'email' => $email,
        'exact' => 'true',
        'max' => 10
    ]);

    $result = keycloakApi('GET', $path, $token);

    if ($result['status'] !== 200) {
       throw new RuntimeException(
            'Recherche Keycloak impossible. HTTP '
            . $result['status']
            . ' - '
            . substr($result['body'], 0, 1000)
        );
    }

    $users = json_decode($result['body'], true);

    if (!is_array($users)) {
        throw new RuntimeException('Réponse Keycloak invalide.');
    }

    $matches = [];

    foreach ($users as $user) {
        if (
            strtolower(trim((string) ($user['email'] ?? '')))
            === strtolower(trim($email))
        ) {
            $matches[] = $user;
        }
    }

    if (count($matches) > 1) {
        throw new RuntimeException('Plusieurs comptes ont cette adresse.');
    }

    return $matches[0] ?? null;
}

function createKeycloakUser(
    int $ancienId,
    string $email,
    string $token
): string {
    $result = keycloakApi('POST', '/users', $token, [
        'username' => $email,
        'email' => $email,
        'enabled' => true,

        // Ne pas prétendre que l'adresse est vérifiée.
        'emailVerified' => false,

        // Conservation de l'ancien identifiant.
        'attributes' => [
            'defichrono_legacy_id' => [(string) $ancienId]
        ]
    ]);

    if ($result['status'] !== 201) {
        throw new RuntimeException(
            'Création Keycloak refusée (HTTP '
            . $result['status'] . ').'
        );
    }

    $location = $result['headers']['location'] ?? '';

    if ($location === '') {
        throw new RuntimeException(
            'Compte créé mais identifiant Keycloak introuvable.'
        );
    }

    return basename(parse_url($location, PHP_URL_PATH));
}

function saveLoginV2(
    PDO $pdo,
    int $ancienId,
    string $email,
    string $sub
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO LoginV2
            (Login, Password, KeycloakSub, Email, AncienID)
         VALUES
            (:login, :password, :sub, :email, :ancien_id)'
    );

    $stmt->execute([
        'login' => $email,
        'password' => '',
        'sub' => $sub,
        'email' => $email,
        'ancien_id' => $ancienId
    ]);
}

$token = getAdminToken();

echo "Connexion Keycloak OK.\n";

$anciens = $pdo->query(
    'SELECT ID, Login FROM Login ORDER BY ID'
)->fetchAll(PDO::FETCH_ASSOC);

$nouveaux = 0;
$dejaPresents = 0;
$ignorés = 0;
$erreurs = 0;

foreach ($anciens as $ancien) {
    $ancienId = (int) $ancien['ID'];
    $email = strtolower(trim((string) $ancien['Login']));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "EMAIL INVALIDE : ID $ancienId\n";
        $ignorés++;
        continue;
    }

    try {
        // Recherche d'un compte déjà présent dans LoginV2.
        $stmt = $pdo->prepare(
            "SELECT ID, KeycloakSub, AncienID
             FROM LoginV2
             WHERE LOWER(TRIM(Login)) = :email
                OR LOWER(TRIM(COALESCE(Email, ''))) = :email
             LIMIT 2"
        );

        $stmt->execute(['email' => $email]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($rows) > 1) {
            echo "DOUBLON LoginV2 : $email\n";
            $ignorés++;
            continue;
        }

        if (count($rows) === 1) {
            $row = $rows[0];

            if (
                $row['AncienID'] !== null
                && (int) $row['AncienID'] !== $ancienId
            ) {
                echo "CONFLIT AncienID : $email\n";
                $ignorés++;
                continue;
            }

            if (!empty($row['KeycloakSub'])) {
                if ($apply && $row['AncienID'] === null) {
                    $update = $pdo->prepare(
                        'UPDATE LoginV2
                         SET AncienID = :ancien_id
                         WHERE ID = :id AND AncienID IS NULL'
                    );

                    $update->execute([
                        'ancien_id' => $ancienId,
                        'id' => $row['ID']
                    ]);
                }

                echo "DEJA PRESENT : $email\n";
                $dejaPresents++;
                continue;
            }
        }

        // Recherche dans Keycloak.
        $user = findKeycloakUser($email, $token);

        if ($user !== null) {
            // On ne rattache pas automatiquement un compte
            // dont l'adresse n'a pas été vérifiée.
            if (empty($user['emailVerified'])) {
                echo "A VERIFIER MANUELLEMENT : $email\n";
                $ignorés++;
                continue;
            }

            $sub = (string) $user['id'];
        } else {
            if (!$apply) {
                echo "A CREER : $email\n";
                $nouveaux++;
                continue;
            }

            $sub = createKeycloakUser(
                $ancienId,
                $email,
                $token
            );
        }

        if ($apply) {
            if ($rows !== []) {
                $update = $pdo->prepare(
                    'UPDATE LoginV2
                     SET KeycloakSub = :sub,
                         Email = :email,
                         AncienID = :ancien_id
                     WHERE ID = :id'
                );

                $update->execute([
                    'sub' => $sub,
                    'email' => $email,
                    'ancien_id' => $ancienId,
                    'id' => $rows[0]['ID']
                ]);
            } else {
                saveLoginV2($pdo, $ancienId, $email, $sub);
            }
        }

        echo ($user !== null ? 'COMPTE EXISTANT' : 'COMPTE CREE')
            . " : $email\n";

        $nouveaux++;

    } catch (Throwable $e) {
        echo "ERREUR ID $ancienId ($email) : "
            . $e->getMessage() . "\n";
        $erreurs++;
    }
}

echo "\n========== BILAN ==========\n";
echo "Comptes traités : " . count($anciens) . "\n";
echo "Nouveaux / à traiter : $nouveaux\n";
echo "Déjà présents : $dejaPresents\n";
echo "Ignorés : $ignorés\n";
echo "Erreurs : $erreurs\n";
echo "Mode : " . ($apply ? 'IMPORTATION' : 'SIMULATION') . "\n";
