<?php
/**
 * Fonctions communes aux codes de réduction
 * (pages/admin/inscriptions/form-Discount-Code.php et actions/action-discount-code-add.php).
 *
 * La colonne ReductionCHF contient des francs, 8000 + pour-cent, ou 9990 + nombre d'étapes offertes.
 * Ces valeurs sont aussi lues par pages/formulaire.php.
 */
require_once __DIR__ . '/resultats-fonctions.php'; // echapper()

const BASE_POURCENT    = 8000;
const BASE_ETAPES      = 9990;
const NOMBRE_CODES_MAX = 500;
const SANS_DATE_LIMITE = '0000-00-00 00:00:00';

/**
 * Courses dont ce compte peut gérer les codes : « nom + année » => ligne de la table Course.
 * Administrateur (niveaux 0 et 4) : toutes ; organisateur (niveau 2) : les siennes ; autres comptes : aucune.
 */
function coursesGerables(PDO $pdo, array $compte): array
{
    $niveau     = $compte['niveau'] ?? null;
    $entreprise = (string) ($compte['NomEntreprise'] ?? '');

    if ($niveau === 0 || $niveau === 4) {
        $stmt = $pdo->query('SELECT * FROM Course');
    } elseif ($niveau === 2 && $entreprise !== '') {
        $stmt = $pdo->prepare('SELECT * FROM Course WHERE KeyNomCourse = :entreprise');
        $stmt->execute(['entreprise' => $entreprise]);
    } else {
        return [];
    }

    $courses = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $course) {
        $courses[$course['Nom_Course'] . substr((string) $course['Date'], 0, 4)] = $course;
    }
    return $courses;
}

/** Valeur à enregistrer dans ReductionCHF, ou null si elle est fausse. */
function coderReduction(string $type, string $valeur): ?string
{
    if ($type === 'chf') {
        $juste = preg_match('/^\d{1,4}(\.\d{1,2})?$/', $valeur) === 1 && (float) $valeur > 0 && (float) $valeur < BASE_POURCENT;
        return $juste ? $valeur : null;
    }
    [$base, $maximum] = ['pourcent' => [BASE_POURCENT, 100], 'etapes' => [BASE_ETAPES, 9]][$type] ?? [0, 0];
    $juste = preg_match('/^\d{1,3}$/', $valeur) === 1 && (int) $valeur >= 1 && (int) $valeur <= $maximum;
    return $juste ? (string) ($base + (int) $valeur) : null;
}

/** Texte affiché pour une valeur de ReductionCHF. */
function texteReduction($valeur): string
{
    $valeur = (float) $valeur;
    if ($valeur > BASE_ETAPES) {
        $nombre = (int) ($valeur - BASE_ETAPES);
        return $nombre . ($nombre > 1 ? ' étapes offertes' : ' étape offerte');
    }
    if ($valeur > BASE_POURCENT) {
        return ($valeur - BASE_POURCENT) . ' %';
    }
    return number_format($valeur, fmod($valeur, 1.0) === 0.0 ? 0 : 2, '.', "'") . ' CHF';
}

/**
 * Codes d'une course, les plus récents d'abord. Un même code créé plusieurs fois donne une seule ligne.
 * Chaque ligne : code, reduction, personne, dateLimit (null : pas de limite), total, utilises, etat.
 */
function listerCodes(PDO $pdo, string $nomCourse): array
{
    $stmt = $pdo->prepare('SELECT Code, ReductionCHF, DateLimit, Nom, Prenom, LoginValid FROM CodeReduction WHERE Course = :course ORDER BY ID DESC');
    $stmt->execute(['course' => $nomCourse]);

    $codes = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
        $cle = json_encode([$ligne['Code'], $ligne['ReductionCHF'], $ligne['DateLimit'], $ligne['Nom'], $ligne['Prenom']], JSON_INVALID_UTF8_SUBSTITUTE);
        $dateLimit = (string) $ligne['DateLimit'];
        $codes[$cle] ??= [
            'code'      => $ligne['Code'],
            'reduction' => texteReduction($ligne['ReductionCHF']),
            'personne'  => trim($ligne['Prenom'] . ' ' . $ligne['Nom']),
            'dateLimit' => $dateLimit === '' || $dateLimit === SANS_DATE_LIMITE ? null : $dateLimit,
            'total'     => 0,
            'utilises'  => 0,
        ];
        $codes[$cle]['total']++;
        $codes[$cle]['utilises'] += (string) $ligne['LoginValid'] === '' ? 0 : 1;
    }

    $maintenant = date('Y-m-d H:i:s');
    foreach ($codes as &$code) {
        if ($code['utilises'] >= $code['total']) {
            $code['etat'] = 'utilise';
        } else {
            $code['etat'] = $code['dateLimit'] !== null && $code['dateLimit'] <= $maintenant ? 'expire' : 'disponible';
        }
    }
    return array_values($codes);
}
