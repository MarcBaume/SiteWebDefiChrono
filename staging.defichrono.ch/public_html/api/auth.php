<?php

require_once __DIR__ . '/config.php';

use Firebase\JWT\JWT;
use Firebase\JWT\JWK;

function verifierToken()
{
    $headers = getallheaders();

    if (empty($headers['Authorization'])) {
        http_response_code(401);
        exit(json_encode(['erreur' => 'Token manquant']));
    }

    if (!preg_match('/^Bearer\s+(.+)$/i', $headers['Authorization'], $matches)) {
        http_response_code(401);
        exit(json_encode(['erreur' => 'Token invalide']));
    }

    $token = $matches[1];

    try {

        $url = KEYCLOAK_ISSUER . '/protocol/openid-connect/certs';

        $jwksJson = file_get_contents($url);

        if ($jwksJson === false) {
            throw new Exception('Impossible de récupérer les clés');
        }

        $jwks = json_decode($jwksJson, true);

        $keys = JWK::parseKeySet($jwks);

        $decoded = JWT::decode($token, $keys);

        // Vérification de l'émetteur
        if ($decoded->iss !== KEYCLOAK_ISSUER) {
            throw new Exception('Issuer incorrect');
        }

        // Vérification de l'audience
        $aud = (array) $decoded->aud;

        if (!in_array(KEYCLOAK_CLIENT_ID, $aud, true)) {
            throw new Exception('Audience incorrecte');
        }

        return $decoded;

    } catch (Throwable $e) {

        http_response_code(401);
        exit(json_encode(['erreur' => 'Authentification refusée']));
    }
}