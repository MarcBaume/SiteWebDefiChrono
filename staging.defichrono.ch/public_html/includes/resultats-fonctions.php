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

/**
 * Retire le numéro d'ordre d'un parcours ou d'un départ : « 1 Poussins » => « Poussins », « 1 10 km » => « 10 km ».
 * Un nombre suivi d'une unité fait partie du nom et reste : « 8 km », « 2 x 1.6 km ». Même règle que dans listes.php.
 */
function nomSansNumero(?string $dossier): string
{
    $unites = 'km|m|miles?|x|h|min|ans|tours?|[ée]tapes?|heures?|coureurs?|personnes?';
    return preg_replace('/^\s*\d+\s+(?!(?:' . $unites . ')(?![\p{L}\d]))(?=\S)/iu', '', $dossier ?? '') ?? (string) $dossier;
}

/** Vrai si le parcours n'a qu'un seul départ, qui porte le même nom que lui. */
function memeNomQueDepart(string $cheminCourse, string $parcours): bool
{
    $departs = listerDossiers("$cheminCourse/$parcours");
    return count($departs) === 1
        && mb_strtolower(trim(nomSansNumero($departs[0]))) === mb_strtolower(trim(nomSansNumero($parcours)));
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

/**
 * Affiche les choix (parcours, départ, étape) : une ligne compacte dans la page et une fenêtre pop-up par choix.
 * Ouverture, retour et envoi sont gérés par js/resultats.js.
 *
 * Chaque niveau : ['parametre', 'legende', 'invite', 'options' (valeur => libellé), 'selection' (0 : rien de choisi)]
 */
function afficherChoix(array $niveaux): void
{
    if ($niveaux === []) {
        return;
    }
    // Un numéro inconnu dans l'URL compte comme « rien de choisi »
    foreach ($niveaux as $cle => $niveau) {
        if (!isset($niveau['options'][$niveau['selection']])) {
            $niveaux[$cle]['selection'] = 0;
        }
    }
    ?>
    <div class="selections">
        <?php foreach ($niveaux as $niveau): ?>
            <button type="button"
                    class="selection<?= $niveau['selection'] === 0 ? ' a-choisir' : '' ?>"
                    data-ouvrir="<?= echapper($niveau['parametre']) ?>"
                    aria-haspopup="dialog">
                <span class="icone-selection">
                    <?php if ($niveau['parametre'] === 'Etape'): ?>
                        <i class="fa fa-flag"></i>
                    <?php else: ?>
                        <img src="/Icones/<?= $niveau['legende'] === 'Parcours' ? 'IconeParcoursBlanc' : 'IconeDepartBlanc' ?>.png" alt="">
                    <?php endif; ?>
                </span>
                <span class="texte-selection">
                    <?php if ($niveau['selection'] === 0): ?>
                        <span class="valeur-selection"><?= echapper($niveau['invite']) ?></span>
                    <?php else: ?>
                        <span class="legende-selection"><?= echapper($niveau['legende']) ?></span>
                        <span class="valeur-selection"><?= echapper($niveau['options'][$niveau['selection']] ?? '') ?></span>
                    <?php endif; ?>
                </span>
                <i class="fa fa-chevron-down fleche-selection"></i>
            </button>
        <?php endforeach; ?>
    </div>

    <?php foreach ($niveaux as $position => $niveau): ?>
        <?php
        $nombre  = count($niveau['options']);
        $idTitre = 'TitreChoix' . $niveau['parametre'];
        ?>
        <dialog class="fenetre-choix" autofocus
                data-choix="<?= echapper($niveau['parametre']) ?>"
                data-selection="<?= (int) $niveau['selection'] ?>"
                aria-labelledby="<?= echapper($idTitre) ?>">
            <div class="entete-choix">
                <?php if ($position > 0): ?>
                    <button type="button" class="bouton-retour" data-retour><i class="fa fa-chevron-left"></i> Retour</button>
                <?php endif; ?>
                <div class="titre-choix" id="<?= echapper($idTitre) ?>"><?= echapper($niveau['invite']) ?></div>
                <button type="button" class="fermer-choix" data-fermer aria-label="Fermer"><i class="fa fa-times"></i></button>
            </div>
            <div class="boutons-choix" style="--colonnes: <?= $nombre <= 3 ? $nombre : ($nombre === 4 ? 2 : 3) ?>">
                <?php foreach ($niveau['options'] as $valeur => $libelle): ?>
                    <button type="button"
                            class="onglet-classement<?= $valeur === $niveau['selection'] ? ' actif' : '' ?>"
                            data-valeur="<?= (int) $valeur ?>"
                            aria-pressed="<?= $valeur === $niveau['selection'] ? 'true' : 'false' ?>">
                        <?= echapper($libelle) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </dialog>
    <?php endforeach; ?>
    <?php
}
