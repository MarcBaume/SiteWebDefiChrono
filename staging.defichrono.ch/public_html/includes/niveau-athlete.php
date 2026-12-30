<?php
/**
 * Points et place d'un athlète sur les 12 derniers mois, calculés avec les lignes de la table Resultat.
 * Les points se changent ici.
 */

require_once __DIR__ . '/resultats-fonctions.php';

const PERIODE_NIVEAU         = '-1 year';
const POINTS_COURSE          = 10; // course ou étape terminée
const BONUS_PREMIERE_MOITIE  = 3;
const BONUS_PREMIER_QUART    = 6;
const BONUS_PODIUM           = 10;
const CLASSES_MINIMUM        = 6;  // pas de bonus dans un classement plus petit

/** Clé d'un classement : même course, parcours, départ, étape et type */
function cleClassement(array $ligne, bool $avecType = true): string
{
    $champs = ['course', 'parcours', 'depart', 'etape'];
    if ($avecType) {
        $champs[] = 'type';
    }
    return mb_strtolower(implode('|', array_map(fn($champ) => trim((string) ($ligne[$champ] ?? '')), $champs)));
}

/** Nombre de classés de chaque classement des courses de l'athlète : [clé => nombre] */
function taillesClassements(PDO $pdo, array $lignes): array
{
    $courses = array_values(array_unique(array_column($lignes, 'course')));
    if ($courses === []) {
        return [];
    }
    $stmt = $pdo->prepare('SELECT Course, Parcours, Depart, Etape, Type, COUNT(*) AS Nombre FROM Resultat
        WHERE Course IN (' . implode(',', array_fill(0, count($courses), '?')) . ')
        GROUP BY Course, Parcours, Depart, Etape, Type');
    $stmt->execute($courses);
    $tailles = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
        $ligne = array_change_key_case($ligne);
        $tailles[cleClassement($ligne)] = (int) $ligne['nombre'];
    }
    return $tailles;
}

/** Date des courses de la table Course : [nom + année, en minuscules => AAAA-MM-JJ] */
function datesCourses(PDO $pdo): array
{
    $dates = [];
    foreach ($pdo->query('SELECT Nom_Course, Date FROM Course ORDER BY Date')->fetchAll(PDO::FETCH_ASSOC) as $course) {
        $date = substr((string) $course['Date'], 0, 10);
        $dates[mb_strtolower(trim($course['Nom_Course'] . substr($date, 0, 4)))] = $date;
    }
    return $dates;
}

/**
 * Date d'une ligne de Resultat (AAAA-MM-JJ) : celle de l'étape (info.json), sinon celle de la course,
 * sinon le milieu de l'année écrite à la fin du nom. Vide si rien n'est connu.
 */
function dateResultat(array $ligne, array $datesCourses): string
{
    $course   = trim((string) $ligne['course']);
    $dossiers = [$course, trim((string) $ligne['parcours']), trim((string) $ligne['depart']), 'Etape' . trim((string) $ligne['etape'])];
    // Les noms viennent de la base : ils ne doivent pas sortir du dossier courses
    $valides = array_filter($dossiers, fn($nom) => $nom !== '' && $nom[0] !== '.' && !preg_match('~[/\\\\\0]~', $nom));
    if (count($valides) === count($dossiers)) {
        $fichier = __DIR__ . '/../courses/' . implode('/', $dossiers) . '/info.json';
        $date = is_file($fichier) ? substr((string) (lireJson($fichier)['Date']['_Value'] ?? ''), 0, 10) : '';
        if (preg_match('/^(19|20)\d{2}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }
    }
    return $datesCourses[mb_strtolower($course)] ?? (preg_match('/(\d{4})$/', $course, $m) ? $m[1] . '-07-01' : '');
}

/** Garde seulement les lignes de la période du niveau, avec leur date */
function lignesDeLaPeriode(array $lignes, array $datesCourses, string $aujourdhui = 'today'): array
{
    $debut = (new DateTimeImmutable($aujourdhui))->modify(PERIODE_NIVEAU)->format('Y-m-d');
    $dates = $gardees = [];
    foreach ($lignes as $ligne) {
        $cle = cleClassement($ligne, false);
        $dates[$cle] ??= dateResultat($ligne, $datesCourses);
        if ($dates[$cle] >= $debut) {
            $gardees[] = $ligne + ['date' => $dates[$cle]];
        }
    }
    return $gardees;
}

/** Classement à utiliser en premier : la catégorie (3), puis hommes / femmes (2), puis le scratch (1). 0 : pas individuel. */
function prioriteClassement(string $type): int
{
    if (preg_match('/duo|[ée]quipe|entreprise|relais/iu', $type)) {
        return 0;
    }
    // « Categorie » : anciens fichiers où toutes les catégories sont mélangées, le nombre de classés n'est pas connu
    if (preg_match('/^cat[ée]gories?$/iu', $type)) {
        return 0;
    }
    if (preg_match('/^scratch$/i', $type)) {
        return 1;
    }
    return preg_match('/^(hommes?|femmes?|dames?)$/i', $type) ? 2 : 3;
}

function bonusClassement(int $place, int $classes): int
{
    if ($classes < CLASSES_MINIMUM) {
        return 0;
    }
    if ($place <= 3) {
        return BONUS_PODIUM;
    }
    if ($place <= $classes / 4) {
        return BONUS_PREMIER_QUART;
    }
    return $place <= $classes / 2 ? BONUS_PREMIERE_MOITIE : 0;
}

/**
 * @param array $lignes  Lignes de Resultat de l'athlète, noms de colonnes en minuscules
 * @param array $tailles Voir taillesClassements()
 * @return array 'points', 'courses', 'podiums' et 'detail' : une entrée par course ou étape comptée,
 *               ['ligne' => classement retenu, 'priorite' => 0 si aucun rang individuel, 'classes', 'bonus']
 */
function calculerNiveau(array $lignes, array $tailles): array
{
    // Courses et étapes terminées : [course => [étape => [lignes avec un rang]]]
    $courses = [];
    foreach ($lignes as $ligne) {
        if (preg_match('/^[1-9]\d*$/', trim((string) $ligne['place']))) {
            $courses[mb_strtolower(trim((string) $ligne['course']))][cleClassement($ligne, false)][] = $ligne;
        }
    }

    $points = $nombre = $podiums = 0;
    $detail = [];
    foreach ($courses as $etapes) {
        // Le général ne compte pas si ses étapes sont connues
        $sansGeneral = array_filter($etapes, fn($etape) => trim((string) $etape[0]['etape']) !== '99');
        foreach ($sansGeneral ?: $etapes as $classements) {
            // La catégorie d'abord ; si elle est trop petite, le classement suivant
            $choix = $montre = null;
            foreach ($classements as $ligne) {
                $priorite = prioriteClassement(trim((string) $ligne['type']));
                $classes  = $tailles[cleClassement($ligne)] ?? 0;
                $essai    = ['ligne' => $ligne, 'priorite' => $priorite, 'classes' => $classes, 'bonus' => 0];
                if ($priorite > 0 && $classes >= CLASSES_MINIMUM && ($choix === null || $priorite > $choix['priorite'])) {
                    $choix = ['bonus' => bonusClassement((int) $ligne['place'], $classes)] + $essai;
                }
                // Tous les classements sont trop petits : le rang est montré quand même, sans bonus
                if ($montre === null || $priorite > $montre['priorite']) {
                    $montre = $essai;
                }
            }
            $bonus   = $choix['bonus'] ?? 0;
            $points += POINTS_COURSE + $bonus;
            $podiums += $bonus === BONUS_PODIUM ? 1 : 0;
            $nombre++;
            $detail[] = $choix ?? $montre;
        }
    }

    return ['points' => $points, 'courses' => $nombre, 'podiums' => $podiums, 'detail' => $detail];
}

/** Même personne malgré les majuscules, les accents ou le nom et le prénom inversés */
function cleAthlete(string $nom, string $prenom, string $annee): string
{
    static $accents = ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ñ' => 'n', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u'];
    $noms = [strtr(mb_strtolower(trim($nom)), $accents), strtr(mb_strtolower(trim($prenom)), $accents)];
    sort($noms);
    return implode('|', $noms) . '|' . trim($annee);
}

/**
 * Classement de tous les athlètes qui ont des points sur la période, du premier au dernier.
 *
 * @return array [cleAthlete => ['nom', 'prenom', 'annee', 'points', 'courses', 'podiums', 'detail', 'place']]
 */
function classementAthletes(PDO $pdo): array
{
    $etapes = $pdo->query('SELECT DISTINCT Course, Parcours, Depart, Etape FROM Resultat')->fetchAll(PDO::FETCH_ASSOC);
    $etapes = lignesDeLaPeriode(array_map('array_change_key_case', $etapes), datesCourses($pdo));
    if ($etapes === []) {
        return [];
    }
    $recentes = [];
    foreach ($etapes as $etape) {
        $recentes[cleClassement($etape, false)] = $etape;
    }
    $courses  = array_values(array_unique(array_column($etapes, 'course')));

    $stmt = $pdo->prepare('SELECT Nom, Prenom, Annee, Place, Temps, Type, Course, Parcours, Depart, Etape FROM Resultat
        WHERE Course IN (' . implode(',', array_fill(0, count($courses), '?')) . ')');
    $stmt->execute($courses);
    $lignes = $types = $personnes = [];
    while ($ligne = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $ligne = array_change_key_case($ligne);
        // Sans année, ce n'est pas une personne (équipe, relais)
        $etape = $recentes[cleClassement($ligne, false)] ?? null;
        if ($etape !== null && preg_match('/^\d{4}$/', trim((string) $ligne['annee']))) {
            $cle  = cleAthlete((string) $ligne['nom'], (string) $ligne['prenom'], (string) $ligne['annee']);
            $type = (string) $ligne['type'];
            $personnes[$cle] ??= [
                'nom'    => trim((string) $ligne['nom']),
                'prenom' => trim((string) $ligne['prenom']),
                'annee'  => (int) $ligne['annee'],
            ];
            // Textes partagés entre les lignes : beaucoup moins de mémoire
            $lignes[$cle][] = $etape + ['type' => $types[$type] ??= $type, 'place' => $ligne['place'], 'temps' => $ligne['temps']];
        }
    }
    $stmt = null;

    $tailles    = taillesClassements($pdo, $etapes);
    $classement = [];
    foreach ($lignes as $cle => $siennes) {
        $total = calculerNiveau($siennes, $tailles);
        if ($total['points'] > 0) {
            $classement[$cle] = $personnes[$cle] + $total;
        }
    }
    uasort($classement, fn($a, $b) => [$b['points'], $a['nom'], $a['prenom']] <=> [$a['points'], $b['nom'], $b['prenom']]);

    // Même nombre de points : même place
    $numero = $place = $points = 0;
    foreach ($classement as &$athlete) {
        $numero++;
        if ($athlete['points'] !== $points) {
            $place  = $numero;
            $points = $athlete['points'];
        }
        $athlete['place'] = $place;
    }
    unset($athlete);
    return $classement;
}
