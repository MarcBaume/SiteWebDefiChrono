<?php
/*
 * Crée des codes de réduction pour une course.
 * Réservé à l'administrateur (niveau 0, toutes les courses) et à l'organisateur (niveau 2, ses courses).
 * Champs POST : NomCourse (nom + année), Code, NbrCode, TypeCodeReduc, ValueCode, DateLimit, NomCode, PrenomCode
 */
require_once __DIR__ . "/../includes/athlete-fonctions.php";
// La session d'abord : elle ne démarre plus si un fichier inclus a déjà affiché quelque chose
$login = loginPourAction();
require_once __DIR__ . "/../includes/MysqlConnect.php";

const CODE_OK             = 1;
const CODE_ERREUR         = -1;
const CODE_INVALIDE       = -2;
const CODE_NON_CONNECTE   = -3;
const CODE_NON_AUTORISE   = -4;
const NOMBRE_CODES_MAX    = 500;
const SANS_DATE_LIMITE    = '0000-00-00 00:00:00';

/** Vrai si la course existe et si ce compte peut la gérer. */
function peutGererCourse(PDO $pdo, array $compte, string $nomCourse): bool
{
    $niveau     = $compte['niveau'] ?? null;
    $entreprise = (string) ($compte['NomEntreprise'] ?? '');

    if ($niveau === 0) {
        $stmt = $pdo->query('SELECT Nom_Course, Date FROM Course');
    } elseif ($niveau === 2 && $entreprise !== '') {
        $stmt = $pdo->prepare('SELECT Nom_Course, Date FROM Course WHERE KeyNomCourse = :entreprise');
        $stmt->execute(['entreprise' => $entreprise]);
    } else {
        return false;
    }

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $course) {
        if ($course['Nom_Course'] . substr((string) $course['Date'], 0, 4) === $nomCourse) {
            return true;
        }
    }
    return false;
}

/** Partie ajoutée à la fin d'un code, impossible à deviner. */
function suffixeAleatoire(int $longueur = 6): string
{
    $caracteres = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $suffixe    = '';
    for ($i = 0; $i < $longueur; $i++) {
        $suffixe .= $caracteres[random_int(0, strlen($caracteres) - 1)];
    }
    return $suffixe;
}

/** Date du formulaire au format de la base, ou null si elle est fausse. Vide = pas de limite. */
function lireDateLimite(string $texte): ?string
{
    if ($texte === '') {
        return SANS_DATE_LIMITE;
    }
    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s'] as $format) {
        $date = DateTime::createFromFormat($format, $texte);
        if ($date && $date->format($format) === $texte) {
            return $date->format('Y-m-d H:i:s');
        }
    }
    return null;
}

$champ = static function (string $nom): string {
    $valeur = $_POST[$nom] ?? '';
    return is_string($valeur) ? trim($valeur) : '';
};

if ($login === null) {
    exit((string) CODE_NON_CONNECTE);
}

try {
    if (!peutGererCourse($pdo, $_SESSION['user'], $champ('NomCourse'))) {
        exit((string) CODE_NON_AUTORISE);
    }

    $code      = $champ('Code');
    $aleatoire = $champ('TypeCodeReduc') === 'ChoiceTypeRandom';
    $nombre    = (int) $champ('NbrCode');
    $valeur    = $champ('ValueCode');
    $dateLimit = lireDateLimite($champ('DateLimit'));

    // « ; » et les retours à la ligne séparent les codes dans une inscription.
    // Valeur : francs, 8000 + pour-cent ou 9990 + nombre d'étapes (voir form-Discount-Code.php)
    $valide = preg_match('/^[^;\r\n]{0,40}$/', $code) === 1
        && ($aleatoire || mb_strlen($code) >= 3)
        && $nombre >= 1 && $nombre <= NOMBRE_CODES_MAX
        && preg_match('/^\d{1,4}(\.\d{1,2})?$/', $valeur) === 1 && (float) $valeur > 0
        && $dateLimit !== null;
    if (!$valide) {
        exit((string) CODE_INVALIDE);
    }

    // Tous les codes sont créés, ou aucun
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO CodeReduction (Code, Course, ReductionCHF, DateLimit, Nom, Prenom)
        VALUES (:code, :course, :reduction, :dateLimit, :nom, :prenom)');
    for ($i = 0; $i < $nombre; $i++) {
        $stmt->execute([
            'code'      => $aleatoire ? $code . suffixeAleatoire() : $code,
            'course'    => $champ('NomCourse'),
            'reduction' => $valeur,
            'dateLimit' => $dateLimit,
            'nom'       => $champ('NomCode'),
            'prenom'    => $champ('PrenomCode'),
        ]);
    }
    $pdo->commit();
    echo CODE_OK;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Codes de réduction : ' . $e->getMessage());
    echo CODE_ERREUR;
}
