<?php
/**
 * Copie les résultats JSON d'une course dans la table Resultat (lue par « Mes résultats »).
 *
 * Chaque coureur a une ligne par classement : Scratch, Hommes ou Femmes, et sa catégorie.
 * L'étape 99 est le classement général. Les anciennes lignes de l'étape sont remplacées.
 */
require_once __DIR__ . '/resultats-fonctions.php';

const DOSSIER_COURSES = __DIR__ . '/../courses';
const POINT_ARRIVEE   = '2';

/** Mêmes emplacements et même ordre que dans pages/resultats.php ; null si l'étape n'a pas de résultats. */
function fichierResultatsJson(string $cheminDepart, int $etape): ?string
{
    $fichiers = $etape === ETAPE_GENERAL
        ? ["$cheminDepart/General/ResultatWeb/ResultatsGeneral.json"]
        : ["$cheminDepart/Etape$etape/ResultatsV2.json", "$cheminDepart/Etape$etape/ResultatWeb/ResultatsV2.json"];
    foreach ($fichiers as $fichier) {
        if (is_file($fichier)) {
            return $fichier;
        }
    }
    return null;
}

/** Étapes d'une course qui ont des résultats : [['parcours', 'depart', 'etape', 'fichier', 'chemin'], …] */
function etapesAvecResultats(string $course): array
{
    $trouvees = [];
    $cheminCourse = DOSSIER_COURSES . '/' . $course;
    foreach (listerDossiers($cheminCourse) as $parcours) {
        foreach (listerDossiers("$cheminCourse/$parcours") as $depart) {
            $chemin = "$cheminCourse/$parcours/$depart";
            foreach (array_keys(listerEtapes($chemin)) as $etape) {
                $fichier = fichierResultatsJson($chemin, $etape);
                if ($fichier !== null) {
                    $trouvees[] = compact('parcours', 'depart', 'etape', 'fichier', 'chemin');
                }
            }
        }
    }
    return $trouvees;
}

/** Courses qui ont des résultats JSON : [nom du dossier => nombre d'étapes], la plus récente en premier. */
function coursesAvecResultats(): array
{
    $courses = [];
    foreach (listerDossiers(DOSSIER_COURSES) as $course) {
        $nombre = count(etapesAvecResultats($course));
        if ($nombre > 0) {
            $courses[$course] = $nombre;
        }
    }
    uksort($courses, fn($a, $b) => [substr($b, -4), $a] <=> [substr($a, -4), $b]);
    return $courses;
}

/** « 00:44:02.5100000 » => « 44:02 », comme sur la page Résultats ; « 1.02:03:04 » (plus d'un jour) => « 26:03:04 » */
function formaterTempsResultat($temps): string
{
    if (!preg_match('/^(?:(\d+)\.)?(\d+):(\d{2}):(\d{2})/', trim((string) $temps), $m)) {
        return '';
    }
    $heures = (int) $m[1] * 24 + (int) $m[2];
    return $heures > 0 ? sprintf('%02d:%s:%s', $heures, $m[3], $m[4]) : "$m[3]:$m[4]";
}

function formaterEcartResultat($ecart): string
{
    $texte = formaterTempsResultat($ecart);
    return $texte === '' || $texte === '00:00' ? '' : '+' . $texte;
}

/** Coureurs classés d'un fichier : ceux du général, ou ceux du point d'arrivée. Null si le fichier est illisible. */
function lireCoureursClasses(string $fichier, bool $general): ?array
{
    $donnees = lireResultatsPublics($fichier, $general);
    if ($donnees === null || $general) {
        return $donnees;
    }
    $coureurs = [];
    foreach ($donnees['ListLivePointDePassage'] as $point) {
        if ((string) ($point['EType'] ?? '') === POINT_ARRIVEE) {
            $coureurs = $point['ListCoureursArrivee'] ?? [];
        }
    }
    return $coureurs;
}

/**
 * Prépare les lignes à enregistrer.
 *
 * @return array{lignes: array, coureurs: int, ignores: int}
 */
function preparerLignes(array $resultats): array
{
    $coureurs = [];
    $ignores  = 0;
    foreach ($resultats as $resultat) {
        $source     = $resultat['Coureur'] ?? [];
        $categorie  = $source['Categorie'] ?? $source;
        $classement = $resultat['CLassementScratch'] ?? [];
        $coureur = [
            'nom'        => trim((string) ($source['Nom'] ?? '')),
            'prenom'     => trim((string) ($source['Prenom'] ?? '')),
            'annee'      => trim((string) ($source['AnneeNaissance'] ?? '')),
            'sexe'       => ['H' => 'Hommes', 'D' => 'Femmes'][$source['Sexe'] ?? ''] ?? '',
            'categorie'  => trim((string) ($categorie['NomCategorie'] ?? '')),
            'classement' => $classement,
        ];
        // Sans nom, année ou rang, « Mes résultats » ne pourrait pas retrouver la personne
        if ($coureur['nom'] === '' || !preg_match('/^\d{4}$/', $coureur['annee']) || (int) ($classement['Position'] ?? 0) < 1) {
            $ignores++;
            continue;
        }
        $coureurs[] = $coureur;
    }

    // Un seul sexe ou une seule catégorie : ce classement serait le même que le scratch
    $avecSexe      = count(array_unique(array_column($coureurs, 'sexe'))) > 1;
    $avecCategorie = count(array_unique(array_column($coureurs, 'categorie'))) > 1;

    $lignes = [];
    foreach ($coureurs as $coureur) {
        $c = $coureur['classement'];
        $types = [['Scratch', $c['Position'], $c['Temps'] ?? '', $c['Ecart'] ?? '']];
        if ($avecSexe) {
            $types[] = [$coureur['sexe'], $c['PositionSexe'] ?? 0, $c['Temps'] ?? '', $c['EcartSexe'] ?? ''];
        }
        if ($avecCategorie) {
            $types[] = [$coureur['categorie'], $c['PositionCategorie'] ?? 0, $c['TempsCat'] ?? '', $c['EcartCategorie'] ?? ''];
        }
        foreach ($types as [$type, $place, $temps, $ecart]) {
            if ($type === '' || (int) $place < 1) {
                continue;
            }
            $lignes[] = [
                'nom'    => $coureur['nom'],
                'prenom' => $coureur['prenom'],
                'annee'  => $coureur['annee'],
                'temps'  => formaterTempsResultat($temps),
                'place'  => (int) $place,
                'ecart'  => formaterEcartResultat($ecart),
                'type'   => $type,
            ];
        }
    }
    return ['lignes' => $lignes, 'coureurs' => count($coureurs), 'ignores' => $ignores];
}

/** Remplace les lignes d'une étape ; en cas d'erreur, les anciennes lignes sont gardées. */
function enregistrerEtape(PDO $pdo, array $etape, array $lignes): void
{
    $pdo->beginTransaction();
    try {
        $cle = ['course' => $etape['course'], 'parcours' => $etape['parcours'], 'depart' => $etape['depart'], 'etape' => $etape['etape']];
        $pdo->prepare('DELETE FROM Resultat WHERE Course = :course AND Parcours = :parcours AND Depart = :depart AND Etape = :etape')
            ->execute($cle);
        $ajout = $pdo->prepare('INSERT INTO Resultat
            (Nom, Prenom, Annee, Temps, Place, Ecart, Type, Course, Parcours, Depart, Etape, Lieu, Distance, Denivele)
            VALUES
            (:nom, :prenom, :annee, :temps, :place, :ecart, :type, :course, :parcours, :depart, :etape, :lieu, :distance, :denivele)');
        $commun = $cle + ['lieu' => $etape['lieu'], 'distance' => $etape['distance'], 'denivele' => $etape['denivele']];
        foreach ($lignes as $ligne) {
            $ajout->execute($ligne + $commun);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Importe toutes les étapes d'une course.
 *
 * @return array Une entrée par étape : parcours, depart, etape, coureurs, lignes, ignores, erreur
 */
function importerCourse(PDO $pdo, string $course): array
{
    $rapport = [];
    foreach (etapesAvecResultats($course) as $trouvee) {
        $general = $trouvee['etape'] === ETAPE_GENERAL;
        $bilan = [
            'parcours' => $trouvee['parcours'], 'depart' => $trouvee['depart'], 'etape' => $trouvee['etape'],
            'coureurs' => 0, 'lignes' => 0, 'ignores' => 0, 'erreur' => '',
        ];
        try {
            $resultats = lireCoureursClasses($trouvee['fichier'], $general);
            if ($resultats === null) {
                $bilan['erreur'] = 'Fichier illisible';
            } else {
                $preparees = preparerLignes($resultats);
                $bilan['coureurs'] = $preparees['coureurs'];
                $bilan['ignores']  = $preparees['ignores'];
                // Un fichier encore vide ne doit pas effacer des résultats déjà enregistrés
                if ($preparees['lignes'] === []) {
                    $bilan['erreur'] = 'Aucun coureur classé';
                } else {
                    $info  = $general ? [] : lireJson($trouvee['chemin'] . '/Etape' . $trouvee['etape'] . '/info.json');
                    $texte = fn(string $champ) => trim((string) ($info[$champ]['_Value'] ?? ''));
                    enregistrerEtape($pdo, [
                        'course' => $course, 'parcours' => $trouvee['parcours'], 'depart' => $trouvee['depart'],
                        'etape' => (string) $trouvee['etape'],
                        'lieu' => $texte('Lieu'), 'distance' => $texte('Distance'), 'denivele' => $texte('Denivelle'),
                    ], $preparees['lignes']);
                    $bilan['lignes'] = count($preparees['lignes']);
                }
            }
        } catch (Throwable $e) {
            error_log("Import des résultats de $course : " . $e->getMessage());
            $bilan['erreur'] = "Erreur de base de données, l'étape n'a pas été modifiée";
        }
        $rapport[] = $bilan;
    }
    return $rapport;
}
