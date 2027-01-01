<?php
/*
 * Crée des codes de réduction pour une course (voir includes/codes-reduction.php pour les droits).
 * Champs POST : NomCourse (nom + année), Code, NbrCode, TypeCode (aleatoire, commun ou personne),
 *               TypeValeur (chf, pourcent ou etapes), Valeur, DateLimit, NomCode, PrenomCode
 */
require_once __DIR__ . "/../includes/athlete-fonctions.php";
// La session d'abord : elle ne démarre plus si un fichier inclus a déjà affiché quelque chose
$login = loginPourAction();
require_once __DIR__ . "/../includes/MysqlConnect.php";
require_once __DIR__ . "/../includes/codes-reduction.php";

const CODE_OK             = 1;
const CODE_ERREUR         = -1;
const CODE_INVALIDE       = -2;
const CODE_NON_CONNECTE   = -3;
const CODE_NON_AUTORISE   = -4;
const CODE_AUTRE_COURSE   = -5;

/** Partie ajoutée à la fin d'un code, impossible à deviner. Sans 0/O ni 1/I/L, que l'on confond en les recopiant. */
function suffixeAleatoire(int $longueur = 6): string
{
    $caracteres = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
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
    $nomCourse = $champ('NomCourse');
    if (!isset(coursesGerables($pdo, $_SESSION['user'])[$nomCourse])) {
        exit((string) CODE_NON_AUTORISE);
    }

    $code      = $champ('Code');
    $type      = $champ('TypeCode');
    $aleatoire = $type === 'aleatoire';
    $nominatif = $type === 'personne';
    $nombre    = $nominatif ? 1 : (int) $champ('NbrCode');
    $nom       = $nominatif ? $champ('NomCode') : '';
    $prenom    = $nominatif ? $champ('PrenomCode') : '';
    $valeur    = coderReduction($champ('TypeValeur'), $champ('Valeur'));
    $dateLimit = lireDateLimite($champ('DateLimit'));

    // « ; » et les retours à la ligne séparent les codes dans une inscription
    $valide = in_array($type, ['aleatoire', 'commun', 'personne'], true)
        && preg_match('/^[^;\r\n]{0,40}$/u', $code) === 1
        && ($aleatoire || mb_strlen($code) >= 3)
        && $nombre >= 1 && $nombre <= NOMBRE_CODES_MAX
        && (!$nominatif || ($nom !== '' && $prenom !== ''))
        && $valeur !== null
        && $dateLimit !== null;
    if (!$valide) {
        exit((string) CODE_INVALIDE);
    }

    // À l'inscription, un code est cherché sans tenir compte de la course : il ne doit servir qu'à une seule
    if (!$aleatoire) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM CodeReduction WHERE Code = :code AND Course <> :course');
        $stmt->execute(['code' => $code, 'course' => $nomCourse]);
        if ((int) $stmt->fetchColumn() > 0) {
            exit((string) CODE_AUTRE_COURSE);
        }
    }

    // Tous les codes sont créés, ou aucun
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO CodeReduction (Code, Course, ReductionCHF, DateLimit, Nom, Prenom)
        VALUES (:code, :course, :reduction, :dateLimit, :nom, :prenom)');
    for ($i = 0; $i < $nombre; $i++) {
        $stmt->execute([
            'code'      => $aleatoire ? $code . suffixeAleatoire() : $code,
            'course'    => $nomCourse,
            'reduction' => $valeur,
            'dateLimit' => $dateLimit,
            'nom'       => $nom,
            'prenom'    => $prenom,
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
