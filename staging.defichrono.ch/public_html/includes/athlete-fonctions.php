<?php
declare(strict_types=1);

/* Partagé par les actions action-member-add, -update et -delete */

const ATHLETE_OK           = 1;
const ATHLETE_ERREUR       = -1;
const ATHLETE_INVALIDE     = -2;
const ATHLETE_NON_CONNECTE = -3;
const ATHLETE_INTROUVABLE  = -4;

/** Login du membre connecté, ou null. Une action qui modifie des données doit arriver en POST. */
function loginPourAction(): ?string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return null;
    }
    $login = $_SESSION['user']['login'] ?? null;
    return is_string($login) && $login !== '' ? $login : null;
}

/** Vrai si l'athlète existe et appartient à ce compte. */
function athleteDuCompte(PDO $pdo, int $id, string $login): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM Membres WHERE ID = :id AND LoginCompte = :login');
    $stmt->execute(['id' => $id, 'login' => $login]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Lit et contrôle les champs envoyés ; null si une donnée obligatoire manque ou est fausse.
 * Le formulaire d'inscription à une course ajoute « Add » au nom des champs.
 */
function lireAthlete(array $source, string $suffixe = ''): ?array
{
    $champ = static function (string $nom) use ($source, $suffixe): string {
        $valeur = $source[$nom . $suffixe] ?? '';
        return is_string($valeur) ? trim($valeur) : '';
    };

    $annee   = $champ('dateNaissance');
    $athlete = [
        'nom'           => majuscules($champ('nom')),
        'prenom'        => majuscules($champ('prenom')),
        'mail'          => $champ('email'),
        'adresse'       => $champ('adresse'),
        'npa'           => $champ('zip'),
        'localite'      => $champ('ville'),
        'pays'          => $champ('pays'),
        'dateNaissance' => $annee . '-01-01 00:00:00',
        'club'          => $champ('club'),
        'sexe'          => $champ('sexe'),
    ];

    $valide = $athlete['nom'] !== '' && mb_strlen($athlete['nom']) <= 50
        && $athlete['prenom'] !== '' && mb_strlen($athlete['prenom']) <= 50
        && filter_var($athlete['mail'], FILTER_VALIDATE_EMAIL) !== false
        && mb_strlen($athlete['npa']) >= 4
        && mb_strlen($athlete['localite']) >= 2
        && preg_match('/^\d{4}$/', $annee) === 1 && (int) $annee >= 1900 && (int) $annee <= (int) date('Y')
        && in_array($athlete['sexe'], ['H', 'D'], true);

    return $valide ? $athlete : null;
}
