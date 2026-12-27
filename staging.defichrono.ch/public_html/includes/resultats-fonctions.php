<?php
/**
 * Fonctions utilisées par pages/resultats.php
 *
 * Arborescence lue :
 *   courses/<course><année>/<parcours>/<départ>/Etape<n>/ResultatsV2.json
 *                                              /Etape<n>/ResultatWeb/classement_*.csv
 *                                              /General/ResultatWeb/ResultatsGeneral.json
 */

const ETAPE_GENERAL = 99;

/** Échappe une valeur avant de l'afficher dans le HTML. */
function echapper($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Lit un paramètre texte de l'URL. */
function parametreTexte(string $nom): string
{
    $valeur = $_GET[$nom] ?? '';
    return is_string($valeur) ? $valeur : '';
}

/** Lit un paramètre entier de l'URL ; 0 signifie « rien de sélectionné ». */
function parametreEntier(string $nom): int
{
    return max(0, (int) parametreTexte($nom));
}

/** Liste les sous-dossiers d'un dossier, sans « info » ni « images ». */
function listerDossiers(string $chemin): array
{
    if (!is_dir($chemin)) {
        return [];
    }
    return array_values(array_filter(
        scandir($chemin),
        fn($nom) => strlen($nom) > 2
            && !in_array($nom, ['info', 'images'], true)
            && is_dir($chemin . '/' . $nom)
    ));
}

/** Retire le numéro d'ordre d'un parcours : « 1 Course à pied » => « Course à pied ». */
function nomParcours(string $dossier): string
{
    return preg_replace('/^\s*\d+\s+/u', '', $dossier) ?? $dossier;
}

/** Retire le numéro d'ordre d'un départ seulement si un autre nombre suit : « 1 10 km » => « 10 km ». */
function nomDepart(string $dossier): string
{
    return preg_replace('/^\s*\d+\s+(?=\d)/u', '', $dossier) ?? $dossier;
}

/** Lit un fichier JSON ; retourne un tableau vide s'il est absent ou invalide. */
function lireJson(string $chemin): array
{
    if (!is_file($chemin)) {
        return [];
    }
    $contenu = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($chemin));
    $donnees = json_decode($contenu, true);
    return is_array($donnees) ? $donnees : [];
}

/** Liste les étapes d'un départ : [numéro => libellé], le classement général en dernier. */
function listerEtapes(string $cheminDepart): array
{
    $etapes = [];
    $general = false;
    foreach (listerDossiers($cheminDepart) as $dossier) {
        if ($dossier === 'General') {
            $general = true;
        } elseif (preg_match('/^Etape(\d+)$/', $dossier, $resultat)) {
            $lieu = lireJson($cheminDepart . '/' . $dossier . '/info.json')['Lieu']['_Value'] ?? '';
            $etapes[(int) $resultat[1]] = trim('Etape ' . $resultat[1] . ' ' . $lieu);
        }
    }
    ksort($etapes);
    if ($general) {
        $etapes[ETAPE_GENERAL] = 'Général';
    }
    return $etapes;
}

/** Liste les classements spéciaux (équipes, duos…) : [nom du fichier => libellé]. */
function listerClassementsSpeciaux(string $dossierWeb): array
{
    $classements = [];
    foreach (is_dir($dossierWeb) ? scandir($dossierWeb) : [] as $fichier) {
        if (preg_match('/^classement_(.+)\.csv$/i', $fichier, $resultat)) {
            $classements[$fichier] = $resultat[1];
        }
    }
    return $classements;
}

/**
 * Lit un classement spécial.
 * Une ligne sans position (membre d'une équipe) est rattachée au groupe de la ligne précédente.
 *
 * @return array{titres: string[], entetes: string[], groupes: array}
 */
function lireClassementCsv(string $chemin): array
{
    $classement = ['titres' => [], 'entetes' => [], 'groupes' => []];
    $contenu = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($chemin));
    if (!mb_check_encoding($contenu, 'UTF-8')) {
        $contenu = mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252');
    }

    foreach (preg_split('/\R/', $contenu, -1, PREG_SPLIT_NO_EMPTY) as $ligne) {
        $cellules = array_map('trim', str_getcsv($ligne, ';', '"', ''));
        if (implode('', $cellules) === '') {
            continue;
        }
        if (in_array('pos', $cellules, true) || in_array('Rang', $cellules, true)) {
            $classement['entetes'] = $cellules;
        } elseif ($classement['entetes'] === []) {
            $classement['titres'][] = trim(implode(' ', $cellules));
        } elseif ($cellules[0] !== '' || $classement['groupes'] === []) {
            $classement['groupes'][] = [$cellules];
        } else {
            $classement['groupes'][array_key_last($classement['groupes'])][] = $cellules;
        }
    }
    return $classement;
}

/**
 * Champs des résultats transmis au navigateur.
 * Tout champ absent de cette liste (e-mail, adresse, login, paiement…) reste sur le serveur :
 * n'ajouter ici que des informations publiques.
 */
function champsPublics(): array
{
    $classement = array_fill_keys([
        'IDEtape', 'NomPointPassage', 'TypePointPassage', 'HeurePassage', 'Temps', 'TempsCat',
        'Position', 'PositionSexe', 'PositionCategorie', 'Ecart', 'EcartSexe', 'EcartCategorie',
    ], true);
    $categorie = array_fill_keys(['NumCategorie', 'NomCategorie', 'debutAnnee', 'finAnnee'], true);

    $coureur = $categorie + array_fill_keys([
        'NumeroDossard', 'Nom', 'Prenom', 'AnneeNaissance', 'localite', 'Club', 'NomEquipe', 'Sexe',
    ], true);
    for ($n = 1; $n <= 6; $n++) {
        $coureur += ["Coureur$n" => true, "NomCoureur$n" => true, "PrenomCoureur$n" => true];
    }
    $coureur += [
        'Categorie'                  => $categorie,
        'ListTempsPointPassage'      => [$classement],
        'ListClassementPointPassage' => [$classement],
    ];

    return [
        'NumeroDossard'     => true,
        'Coureur'           => $coureur,
        'CLassementScratch' => $classement,
        'ListResultatEtape' => [['EtapeNom' => true, 'CLassementScratch' => $classement]],
    ];
}

/**
 * Ne garde que les champs du modèle.
 * Modèle : true = valeur simple, [modèle] = liste, ['champ' => modèle] = objet.
 */
function filtrerChamps($donnees, $modele)
{
    if ($modele === true) {
        // Le classement général enveloppe ses valeurs : { "_Value": "..." }
        $valeur = is_array($donnees) ? ($donnees['_Value'] ?? null) : $donnees;
        return is_array($valeur) ? null : $valeur;
    }
    if (!is_array($donnees)) {
        return null;
    }
    if (array_is_list($modele)) {
        return array_map(fn($element) => filtrerChamps($element, $modele[0]), array_values($donnees));
    }
    $resultat = [];
    foreach ($modele as $champ => $sousModele) {
        if (isset($donnees[$champ])) {
            $resultat[$champ] = filtrerChamps($donnees[$champ], $sousModele);
        }
    }
    return $resultat;
}

/** Lit un fichier de résultats sans ses données personnelles ; null s'il est illisible. */
function lireResultatsPublics(string $chemin, bool $general): ?array
{
    $donnees = lireJson($chemin);
    if ($general) {
        return $donnees === [] ? null : filtrerChamps($donnees, [champsPublics()]);
    }
    if (!isset($donnees['ListLivePointDePassage'])) {
        return null;
    }
    return filtrerChamps($donnees, [
        'ListLivePointDePassage' => [[
            'Name'                 => true,
            'Distance'             => true,
            'EType'                => true,
            'NameDepart'           => true,
            'ListCoureursArrivee'  => [champsPublics()],
            'ListCoureursRestant'  => [champsPublics()],
        ]],
    ]);
}

/** Transforme un chemin de fichier en URL (accents, espaces, #, %…). */
function cheminVersUrl(string $chemin): string
{
    return implode('/', array_map('rawurlencode', explode('/', $chemin)));
}

/** Affiche une liste déroulante qui recharge la page (voir js/resultats.js). */
function afficherSelection(string $parametre, string $legende, string $invite, array $options, int $selection): void
{
    ?>
    <fieldset class="fieldsetResultat">
        <legend class="LegendResultat"><?= echapper($legende) ?></legend>
        <select data-parametre="<?= echapper($parametre) ?>" aria-label="<?= echapper($legende) ?>">
            <option value="0"><?= echapper($invite) ?></option>
            <?php foreach ($options as $valeur => $libelle): ?>
                <option value="<?= (int) $valeur ?>"<?= $valeur === $selection ? ' selected' : '' ?>><?= echapper($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </fieldset>
    <?php
}
