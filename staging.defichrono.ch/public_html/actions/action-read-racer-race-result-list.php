<?php
/*
 * Résultats d'un athlète du compte connecté (POST « ID »).
 * Répond en JSON : { code, editions, niveau } ; code vaut 1 si tout va bien, sinon une erreur (voir athlete-fonctions.php).
 */
require_once __DIR__ . "/../includes/athlete-fonctions.php";
// La session d'abord : elle ne démarre plus si un fichier inclus a déjà affiché quelque chose
$login = loginPourAction();
ob_start();
require_once __DIR__ . "/../includes/MysqlConnect.php";
require_once __DIR__ . "/../includes/resultats-fonctions.php";
require_once __DIR__ . "/../includes/niveau-athlete.php";

const ETAPE_GENERALE = '99';

function repondre(int $code, array $editions = [], ?array $niveau = null): void
{
    ob_end_clean(); // rien d'autre que le JSON ne doit être envoyé
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['code' => $code, 'editions' => $editions, 'niveau' => $niveau], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
}

/** Logo de la course, ou null ; « course » est aussi le nom de son dossier. */
function logoCourse(string $course): ?string
{
    $chemin = 'courses/' . basename($course) . '/info/images/logo.jpg';
    return is_file(__DIR__ . '/../' . $chemin) ? '/' . cheminVersUrl($chemin) : null;
}

function titreEtape(string $etape): string
{
    if ($etape === ETAPE_GENERALE) {
        return 'Général';
    }
    return ctype_digit($etape) ? 'Étape ' . $etape : $etape;
}

/** Groupe les lignes de la table Resultat par course et année, puis par étape ; la plus récente en premier. */
function grouperResultats(array $lignes): array
{
    $editions = [];
    foreach ($lignes as $ligne) {
        $ligne = array_map(fn($valeur) => trim((string) $valeur), array_change_key_case($ligne));

        // La colonne Course contient le nom suivi de l'année : « Trophée du Doubs2019 »
        $avecAnnee = preg_match('/^(.*?)\s*(\d{4})$/us', $ligne['course'], $morceaux) === 1;
        $edition   = &$editions[$ligne['course']];
        $edition ??= [
            'course' => $avecAnnee ? $morceaux[1] : $ligne['course'],
            'annee'  => $avecAnnee ? $morceaux[2] : '',
            'logo'   => logoCourse($ligne['course']),
            'etapes' => [],
        ];

        $parcours = nomSansNumero($ligne['parcours'] ?? '');
        $depart   = nomSansNumero($ligne['depart'] ?? '');
        $etape    = &$edition['etapes'][$ligne['etape'] . '|' . $parcours . '|' . $depart];
        $etape ??= [
            'numero'      => $ligne['etape'],
            'titre'       => titreEtape($ligne['etape']),
            'details'     => array_values(array_unique(array_filter(
                [$parcours, $depart, $ligne['lieu'] ?? '', $ligne['distance'] ?? '', $ligne['denivele'] ?? ''],
                fn($texte) => $texte !== ''
            ))),
            'classements' => [],
        ];
        $etape['classements'][] = [
            'type'  => $ligne['type'],
            'place' => $ligne['place'],
            'temps' => $ligne['temps'],
            'ecart' => $ligne['ecart'],
        ];
        unset($edition, $etape);
    }

    foreach ($editions as &$edition) {
        usort($edition['etapes'], fn($a, $b) => strnatcmp($a['numero'], $b['numero']));
    }
    unset($edition);
    usort($editions, fn($a, $b) => [$b['annee'], $a['course']] <=> [$a['annee'], $b['course']]);
    return $editions;
}

try {
    if ($login === null) {
        repondre(ATHLETE_NON_CONNECTE);
    }

    // Le nom et l'année viennent du compte, jamais du navigateur
    $stmt = $pdo->prepare('SELECT Nom, Prenom, DateNaissance FROM Membres WHERE ID = :id AND LoginCompte = :login');
    $stmt->execute(['id' => (int) ($_POST['ID'] ?? 0), 'login' => $login]);
    $athlete = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($athlete === false) {
        repondre(ATHLETE_INTROUVABLE);
    }

    // Le nom et le prénom sont parfois inversés, dans le compte ou dans les résultats
    $stmt = $pdo->prepare('SELECT * FROM Resultat
        WHERE Annee = :annee
        AND ((Nom = :nom AND Prenom = :prenom) OR (Nom = :prenomInverse AND Prenom = :nomInverse))');
    $stmt->execute([
        'annee'         => substr((string) $athlete['DateNaissance'], 0, 4),
        'nom'           => $athlete['Nom'],
        'prenom'        => $athlete['Prenom'],
        'nomInverse'    => $athlete['Nom'],
        'prenomInverse' => $athlete['Prenom'],
    ]);
    $lignes = array_map('array_change_key_case', $stmt->fetchAll(PDO::FETCH_ASSOC));
    $niveau = null;
    if ($lignes !== []) {
        $classement = classementAthletes($pdo);
        $cle        = cleAthlete((string) $athlete['Nom'], (string) $athlete['Prenom'], substr((string) $athlete['DateNaissance'], 0, 4));
        $niveau     = ['place' => $classement[$cle]['place'] ?? null, 'total' => count($classement)];
    }
    repondre(ATHLETE_OK, grouperResultats($lignes), $niveau);
} catch (Throwable $e) {
    error_log("Résultats de l'athlète : " . $e->getMessage());
    repondre(ATHLETE_ERREUR);
}
