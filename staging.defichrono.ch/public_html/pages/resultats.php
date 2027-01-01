<?php
// Vrai depuis resultats-integration.php : page affichée dans le site d'un client, sans en-tête ni menu
$modeIntegre = $modeIntegre ?? false;

require_once __DIR__ . '/../includes/Header.php';
require_once __DIR__ . '/../includes/dataRaceSelected.php';
require_once __DIR__ . '/../includes/resultats-fonctions.php';

// Vrai depuis resultats-live.php : les données viennent alors de l'API
$modeLive = $modeLive ?? false;

if (empty($NOM_COURSE)) {
    echo '<p class="resultats-message">Aucune course sélectionnée.</p>';
    exit;
}

if (!$modeIntegre) {
    require_once __DIR__ . '/../includes/menuPages.php';
}

/************************** Sélection : parcours, départ, étape **************************/

$cheminCourse = '../courses/' . $NOM_COURSE . $ANNEE_COURSE;

// Les listes commencent à 1 : 0 signifie « rien de sélectionné »
$listeParcours = listerDossiers($cheminCourse);
$numParcours   = count($listeParcours) === 1 ? 1 : parametreEntier('Parcours');
$parcours      = $listeParcours[$numParcours - 1] ?? null;

$listeDeparts = $parcours === null ? [] : listerDossiers("$cheminCourse/$parcours");
$numDepart    = count($listeDeparts) === 1 ? 1 : parametreEntier('Depart');
$depart       = $listeDeparts[$numDepart - 1] ?? null;

$cheminDepart = $depart === null ? null : "$cheminCourse/$parcours/$depart";
$listeEtapes  = $cheminDepart === null ? [] : listerEtapes($cheminDepart);
$numEtape     = count($listeEtapes) === 1 ? array_key_first($listeEtapes) : parametreEntier('Etape');
if (!isset($listeEtapes[$numEtape])) {
    $numEtape = 0;
}

/************************** Résultats de l'étape choisie **************************/

$estGeneral           = $numEtape === ETAPE_GENERAL;
$classementsSpeciaux  = [];
$fichierResultats     = null;
$fichierGpx           = null;
$infoEtape            = [];

if ($numEtape > 0) {
    $cheminEtape = $cheminDepart . '/' . ($estGeneral ? 'General' : "Etape$numEtape");
    $classementsSpeciaux = listerClassementsSpeciaux("$cheminEtape/ResultatWeb");

    // Selon la course, ResultatsV2.json est dans EtapeN ou dans EtapeN/ResultatWeb ; le premier trouvé est utilisé
    $emplacements = $estGeneral
        ? ['ResultatWeb/ResultatsGeneral.json']
        : ['ResultatsV2.json', 'ResultatWeb/ResultatsV2.json'];
    foreach ($emplacements as $emplacement) {
        if (is_file("$cheminEtape/$emplacement")) {
            $fichierResultats = "$cheminEtape/$emplacement";
            break;
        }
    }

    if (!$estGeneral && is_file("$cheminEtape/images/Etape.xml")) {
        $fichierGpx = "$cheminEtape/images/Etape.xml";
        $infoEtape  = lireJson("$cheminEtape/info.json");
    }
}

/************************** Type de classement **************************/

// « File<nom du fichier> » désigne un classement spécial.
// Seuls les fichiers réellement listés sont acceptés, jamais un chemin venu de l'URL.
$typeClassement = parametreTexte('TypeClassement');
$fichierSpecial = str_starts_with($typeClassement, 'File') ? substr($typeClassement, 4) : null;
if ($fichierSpecial !== null && !isset($classementsSpeciaux[$fichierSpecial])) {
    $fichierSpecial = null;
}
if ($fichierSpecial === null && !in_array($typeClassement, ['Categorie', 'Sexe', 'Scratch'], true)) {
    $typeClassement = 'Scratch';
}

$classementCsv = $fichierSpecial === null ? null : lireClassementCsv("$cheminEtape/ResultatWeb/$fichierSpecial");
// En direct, la page s'affiche même avant les premiers résultats. Un classement spécial reste lu par PHP.
$enDirect = $modeLive && $numEtape > 0 && $fichierSpecial === null;
$resultatsDisponibles = $fichierResultats !== null || $classementsSpeciaux !== [] || $enDirect;

$boutonsClassement = [];
if ($fichierResultats !== null || $enDirect) {
    $boutonsClassement = ['Categorie' => 'Catégorie', 'Sexe' => 'Hommes / Femmes', 'Scratch' => 'Scratch'];
}
foreach ($classementsSpeciaux as $fichier => $libelle) {
    $boutonsClassement["File$fichier"] = $libelle;
}

/************************** Données transmises au JavaScript **************************/

// Les JSON complets contiennent des données personnelles : seuls les champs publics sont transmis
$resultats = $fichierResultats === null || $enDirect ? null : lireResultatsPublics($fichierResultats, $estGeneral);

// Titres du PDF ; parcours et départ portent souvent le même nom
$detailsPdf = $numEtape === 0 ? [] : array_values(array_unique(array_filter([
    nomSansNumero($parcours),
    nomSansNumero($depart),
    count($listeEtapes) > 1 ? $listeEtapes[$numEtape] : '',
    $boutonsClassement[$typeClassement] ?? '',
])));

// Logos du PDF : la manifestation à gauche si elle en a un, Défi Chrono à droite
$logoCourse = "$cheminCourse/info/images/logo.jpg";
$logosPdf   = [
    is_file($logoCourse) ? cheminVersUrl($logoCourse) : null,
    '../images/LogoDefiChrono.svg',
];

$configuration = [
    'titres'         => ['course' => "$NOM_COURSE $ANNEE_COURSE", 'details' => $detailsPdf],
    'logosPdf'       => $logosPdf,
    'typeClassement' => $typeClassement,
    'nomClassement'  => parametreTexte('NomClassement'),
    'integre'        => $modeIntegre,
    'general'        => $estGeneral,
    'numEtape'       => $numEtape,
    'depart'         => $depart,
    'resultats'      => $resultats,
    'erreurLecture'  => $fichierResultats !== null && $resultats === null && !$enDirect,
    'urlApi'         => !$enDirect ? null : '../api/api-resultats-live.php?' . http_build_query([
        'course'   => $NOM_COURSE . $ANNEE_COURSE,
        'parcours' => $parcours,
        'depart'   => $depart,
        'etape'    => $numEtape,
    ]),
    'urlGpx'         => $fichierGpx === null ? null : cheminVersUrl($fichierGpx),
    'pointsPassage'  => $infoEtape['ListPointPassage']['ListItem'] ?? [],
];
?>
<link rel="stylesheet" href="../css/resultats.css?v=<?= filemtime(__DIR__ . '/../css/resultats.css') ?>">
<?php if ($modeIntegre): ?>
<link rel="stylesheet" href="../css/resultats-integration.css?v=<?= filemtime(__DIR__ . '/../css/resultats-integration.css') ?>">
<?php endif; ?>

<div id="Top1"></div>
<a href="#Top1" id="GoToTop" class="GoToTop" aria-label="Retour en haut de la page">
    <i class="fa fa-arrow-up"></i>
</a>

<form method="get" id="FormSendIndfo">
    <input type="hidden" name="IdRace" value="<?= (int) $IdRace ?>">
    <input type="hidden" name="Parcours" value="<?= $numParcours ?>">
    <input type="hidden" name="Depart" value="<?= $numDepart ?>">
    <input type="hidden" name="Etape" value="<?= $numEtape ?>">
    <input type="hidden" name="TypeClassement" value="<?= echapper($typeClassement) ?>">
    <input type="hidden" name="NomClassement" value="<?= echapper($configuration['nomClassement']) ?>">
</form>

<?php
/************************** Choix du parcours, du départ et de l'étape **************************/

$niveaux = [];
if (count($listeParcours) > 1) {
    $options = array_combine(range(1, count($listeParcours)), array_map('nomSansNumero', $listeParcours));
    // Parcours et départ de même nom : un seul choix, appelé « Départ ».
    // Tant que rien n'est choisi, il faut que ce soit le cas de tous les parcours.
    $memeNom = true;
    foreach ($parcours === null ? $listeParcours : [$parcours] as $dossier) {
        $memeNom = $memeNom && memeNomQueDepart($cheminCourse, $dossier);
    }
    if ($memeNom) {
        $niveaux[] = ['parametre' => 'Parcours', 'legende' => 'Départ', 'invite' => 'Sélectionne un départ', 'options' => $options, 'selection' => $numParcours];
    } else {
        $niveaux[] = ['parametre' => 'Parcours', 'legende' => 'Parcours', 'invite' => 'Sélectionne un parcours', 'options' => $options, 'selection' => $numParcours];
    }
}
if (count($listeDeparts) > 1) {
    $options = array_combine(range(1, count($listeDeparts)), array_map('nomSansNumero', $listeDeparts));
    $niveaux[] = ['parametre' => 'Depart', 'legende' => 'Départ', 'invite' => 'Sélectionne un départ', 'options' => $options, 'selection' => $numDepart];
}
if (count($listeEtapes) > 1) {
    $niveaux[] = ['parametre' => 'Etape', 'legende' => 'Étape', 'invite' => 'Sélectionne une étape', 'options' => $listeEtapes, 'selection' => $numEtape];
}
afficherChoix($niveaux);

// Un parcours ou un départ unique n'a pas de fenêtre de choix : son nom est rappelé au-dessus des résultats,
// sauf s'il est déjà affiché dans la ligne des choix
if ($numEtape > 0) {
    $nomsUniques = [];
    if (count($listeParcours) === 1) {
        $nomsUniques[] = nomSansNumero($parcours);
    }
    if (count($listeDeparts) === 1) {
        $nomsUniques[] = nomSansNumero($depart);
    }
    $nomsAffiches = array_map(fn($niveau) => $niveau['options'][$niveau['selection']] ?? '', $niveaux);
    $nomsUniques  = array_diff(array_unique($nomsUniques), $nomsAffiches);
    if ($nomsUniques !== []) {
        echo '<div class="nom-unique">' . echapper(implode(' • ', $nomsUniques)) . '</div>';
    }
}
if ($depart === null && !$modeIntegre) {
    include __DIR__ . '/../includes/sponsors.php';
}
?>

<?php if ($enDirect): ?>
    <p id="EtatDirect" class="etat-direct attente" role="status"><span class="point-direct"></span> <span>Chargement des résultats…</span></p>
<?php endif; ?>

<div id="ViewGraphique"></div>

<?php if ($resultatsDisponibles): ?>
    <?php $nombreBoutons = count($boutonsClassement); // 6 boutons : deux lignes de 3 ?>
    <div id="TypeClassement" style="--colonnes: <?= $nombreBoutons <= 4 ? $nombreBoutons : ($nombreBoutons <= 6 ? 3 : 4) ?>">
        <?php foreach ($boutonsClassement as $type => $libelle): ?>
            <button type="button"
                    class="onglet-classement<?= $type === $typeClassement ? ' actif' : '' ?>"
                    data-type-classement="<?= echapper($type) ?>"
                    aria-pressed="<?= $type === $typeClassement ? 'true' : 'false' ?>">
                <?= echapper($libelle) ?>
            </button>
        <?php endforeach; ?>
    </div>
    <div id="NomClassement"></div>
    <div id="FilterDepart">
        <i class="fa fa-search"></i>
        <input type="search" id="InputSearch" placeholder="Nom / prénom / dossard recherché...">
        <?php if ($resultats !== null || $classementCsv !== null || $enDirect): ?>
            <button type="button" id="BoutonPdf"><i class="fa fa-file-pdf-o"></i> PDF</button>
        <?php endif; ?>
    </div>
    <p id="AucunePersonne" class="resultats-message" role="status" hidden>Aucune personne trouvée</p>
<?php endif; ?>

<p id="Informations" class="resultats-message"<?= $numEtape > 0 && !$resultatsDisponibles ? '' : ' hidden' ?>>Les résultats ne sont pas encore disponibles pour ce départ.</p>

<div id="ViewLiveCoureur">
    <?php if ($classementCsv !== null): ?>
        <?php foreach ($classementCsv['titres'] as $titre): ?>
            <p class="titre-classement"><?= echapper($titre) ?></p>
        <?php endforeach; ?>
        <table class="liste-resultats tableau-equipes">
            <thead>
                <tr>
                    <?php foreach ($classementCsv['entetes'] as $entete): ?>
                        <th><?= echapper($entete) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <?php foreach ($classementCsv['groupes'] as $groupe): ?>
                <tbody class="groupe">
                    <?php foreach ($groupe as $cellules): ?>
                        <tr class="<?= $cellules[0] !== '' ? 'ligne-equipe' : 'ligne-membre' ?>">
                            <?php foreach ($cellules as $colonne => $cellule): ?>
                                <?php $medaille = $colonne === 0 && in_array($cellule, ['1', '2', '3'], true); ?>
                                <td><?php if ($medaille): ?><span class="medaille medaille-<?= $cellule ?>"><?= $cellule ?></span><?php else: ?><?= echapper($cellule) ?><?php endif; ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<script>
    window.CONFIG_RESULTATS = <?= json_encode($configuration, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
</script>
<script src="../js/maps.js?v=<?= filemtime(__DIR__ . '/../js/maps.js') ?>"></script>
<script src="../js/resultats-pdf.js?v=<?= filemtime(__DIR__ . '/../js/resultats-pdf.js') ?>"></script>
<script src="../js/resultats.js?v=<?= filemtime(__DIR__ . '/../js/resultats.js') ?>"></script>
<?php if ($enDirect): ?>
    <script src="../js/resultats-live.js?v=<?= filemtime(__DIR__ . '/../js/resultats-live.js') ?>"></script>
<?php endif; ?>
<?php
if (!$modeIntegre) {
    require __DIR__ . '/../includes/footer.php';
}
?>
</body>
</html>
