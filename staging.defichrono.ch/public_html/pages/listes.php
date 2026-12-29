<?php
/* Liste de départ d'une course : un tableau par départ. */
require_once __DIR__ . "/../includes/Header.php";
require_once __DIR__ . "/../includes/dataRaceSelected.php";

if (empty($course)) {
    echo '<p>Aucune course sélectionnée.</p></body></html>';
    exit;
}
require_once __DIR__ . "/../includes/menuPages.php";

function h($texte): string
{
    return htmlspecialchars(trim((string) $texte));
}

/**
 * Enlève le numéro de tri placé devant un nom : « 3 Walking » donne « Walking », « 1 8 km » donne « 8 km ».
 * Un nombre suivi d'une unité fait partie du nom et reste : « 8 km », « 2 x 1.6 km », « 4 étapes ».
 */
function nettoyerNom(?string $nom): string
{
    $unites = 'km|m|miles?|x|h|min|ans|tours?|[ée]tapes?|heures?|coureurs?|personnes?';
    return preg_replace('/^\s*\d+\s+(?!(?:' . $unites . ')(?![\p{L}\d]))(?=\S)/iu', '', $nom ?? '') ?? (string) $nom;
}

/** Seule l'année de naissance est affichée, jamais la date complète. */
function anneeNaissance($date): string
{
    return preg_match('/(?:19|20)\d{2}/', (string) $date, $trouve) ? $trouve[0] : '';
}

/** Coureurs d'une équipe : [numéro => « Nom Prénom »]. Vide pour une inscription individuelle. */
function coureursRelais(array $inscrit): array
{
    if (strlen(trim((string) $inscrit['PrenomDisc2'])) < 2) {
        return [];
    }
    $coureurs = [];
    for ($n = 1; $n <= 6; $n++) {
        $nom = trim($inscrit["NomDisc$n"] . ' ' . $inscrit["PrenomDisc$n"]);
        if ($nom !== '') {
            $coureurs[$n] = $nom;
        }
    }
    return $coureurs;
}

/** Vrai si le paiement est en attente, refusé, annulé ou remboursé. « Sur place » et « Bon » comptent comme valides. */
function paiementNonValide(array $inscrit): bool
{
    $statut = strtolower(trim((string) $inscrit['Payer']));
    return in_array($statut, ['en attente', 'refusé', 'refused', 'declined', 'cancelled', 'refunded'], true);
}

/** Icônes de paiement ; avec plusieurs étapes, un drapeau par crédit déjà utilisé. */
function iconesPaiement(array $inscrit, bool $parEtape): string
{
    if (paiementNonValide($inscrit)) {
        return '<i class="fa fa-hourglass-o icone-attente" title="Paiement non validé"></i>';
    }
    $valide = '<i class="fa fa-check-circle icone-valide" title="Inscription validée"></i> ';
    if (!$parEtape) {
        return $valide;
    }
    $credits  = (int) substr((string) ($inscrit['NbrEtape'] ?? '1'), 0, 1);
    $utilises = max(0, (int) $inscrit['NombreCreditUtilise']);
    return str_repeat($valide, max(0, $credits - $utilises))
        . str_repeat('<i class="fa fa-flag" title="Étape courue"></i> ', $utilises);
}

/* ------------------------------ Lecture des inscrits ------------------------------ */

$nomDossier = $NOM_COURSE . $ANNEE_COURSE;

// Sans dossier de parcours, la course n'est pas encore prête
$dossiersParcours = array_filter(
    glob(__DIR__ . '/../courses/' . addcslashes($nomDossier, '[]*?{}\\') . '/*', GLOB_ONLYDIR) ?: [],
    fn($dossier) => basename($dossier) !== 'info'
);

$sql = 'SELECT * FROM inscription WHERE course = :course';
$parametres = ['course' => $nomDossier];
if (!empty($_GET['Parcours']) && is_string($_GET['Parcours'])) {
    $sql .= ' AND parcours = :parcours';
    $parametres['parcours'] = $_GET['Parcours'];
}
$stmt = $pdo->prepare($sql . ' ORDER BY parcours ASC, NomDepart ASC, Nom ASC, Prenom ASC');
$stmt->execute($parametres);

// Les inscriptions non payées sont cachées, sauf si la course affiche tout le monde (AllPeopleOnStartList)
$departs = [];
$total   = 0;
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $inscrit) {
    if (paiementNonValide($inscrit) && empty($course['AllPeopleOnStartList'])) {
        continue;
    }
    $departs[$inscrit['parcours'] . '|' . $inscrit['NomDepart']][] = $inscrit;
    $total++;
}

$avecPaiement = !empty($course['InscriptionWithPayment']);
$parEtape     = (int) ($_GET['NbrEtape'] ?? 1) > 1;
$avecEquipe   = $NOM_COURSE === 'BCJ Challenge';

// Jura Défi : chaque coureur du relais a sa discipline
$disciplines = [];
if (!empty($course['JuraDefi'])) {
    $disciplines = $ANNEE_COURSE == 2021
        ? [1 => 'Roller', 'Course', 'VTT', 'Vélo de route', 'Vélo de route', 'VTT']
        : [1 => 'Roller', 'Course', 'Natation', 'Course Montagne', 'Vélo de route', 'VTT'];
}
?>
<link rel="stylesheet" href="/css/informations.css?v=<?= filemtime(__DIR__ . '/../css/informations.css') ?>">
<link rel="stylesheet" href="/css/listes.css?v=<?= filemtime(__DIR__ . '/../css/listes.css') ?>">

<div id="Top1"></div>
<a href="#Top1" id="GoToTop" class="GoToTop" aria-label="Retour en haut"><i class="fa fa-arrow-up"></i></a>

<?php if (!$dossiersParcours): ?>
    <div class="message-liste">La liste de départ n'est pas encore disponible.</div>
<?php elseif ($total === 0): ?>
    <div class="message-liste">Personne n'est encore inscrit.</div>
<?php else: ?>
    <div class="barre-liste">
        <div class="total-inscrits"><i class="fa fa-users"></i><span><b><?= $total ?></b> inscrit<?= $total > 1 ? 's' : '' ?></span></div>
        <label class="recherche-liste">
            <i class="fa fa-search"></i>
            <input type="search" id="RechercheListe" placeholder="Nom, club, localité…" aria-label="Rechercher un inscrit" autocomplete="off">
        </label>
    </div>
    <div class="message-liste" id="AucunResultat" hidden>Aucun inscrit ne correspond à la recherche.</div>

    <?php foreach ($departs as $inscrits):
        $nomParcours = nettoyerNom($inscrits[0]['parcours']);
        $nomDepart   = nettoyerNom($inscrits[0]['NomDepart']);
        $nombre      = count($inscrits);
        $relais      = array_filter(array_map('coureursRelais', $inscrits));
        ?>
        <section class="bloc-parcours depart">
            <div class="titre-bloc">
                <img src="/Icones/IconeDepartBlanc.png" alt="">
                <div>
                    <div class="nom-bloc"><?= h($nomParcours) ?><?= $nomDepart !== '' && $nomDepart !== $nomParcours ? ' – ' . h($nomDepart) : '' ?></div>
                    <div class="details-bloc"><?= $nombre . ' ' . ($relais ? 'équipe' : 'inscrit') . ($nombre > 1 ? 's' : '') ?></div>
                </div>
            </div>
            <table class="tableau-parcours<?= $avecEquipe ? ' avec-equipe' : '' ?>">
                <tr>
                    <?php if ($relais): ?>
                        <th class="colonne-equipe">Équipe</th>
                        <th>Coureurs</th>
                    <?php else: ?>
                        <th class="colonne-icone"></th>
                        <th class="colonne-nom">Nom</th>
                        <th>Localité / Club</th>
                        <th class="centre colonne-petite">Année</th>
                        <?php if ($avecEquipe): ?><th class="colonne-club">Équipe</th><?php endif; ?>
                        <th class="centre colonne-petite">Cat.</th>
                    <?php endif; ?>
                    <?php if ($avecPaiement): ?><th class="colonne-icone"></th><?php endif; ?>
                </tr>
                <?php foreach ($inscrits as $inscrit):
                    $femme = $inscrit['sexe'] === 'D';
                    $homme = $inscrit['sexe'] === 'H';
                    $nom   = trim($inscrit['Nom'] . ' ' . $inscrit['Prenom']);
                    ?>
                    <tr class="inscrit">
                        <?php if ($relais): ?>
                            <td class="nom-coureur"><?= h($inscrit['NomEquipe']) ?></td>
                            <td>
                                <div class="coureurs-relais">
                                    <?php foreach (coureursRelais($inscrit) ?: [1 => $nom] as $n => $coureur): ?>
                                        <span><small><?= $disciplines[$n] ?? "$n." ?></small> <?= h($coureur) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        <?php else: ?>
                            <td class="colonne-icone"><?php if ($femme): ?><i class="fa fa-female icone-femme" title="Femme"></i><?php elseif ($homme): ?><i class="fa fa-male icone-homme" title="Homme"></i><?php endif; ?></td>
                            <td class="nom-coureur"><?= h($nom) ?></td>
                            <td class="precision"><?= h($inscrit['localite']) ?><?= trim((string) $inscrit['club']) !== '' ? '<br><b>' . h($inscrit['club']) . '</b>' : '' ?></td>
                            <td class="centre precision"><?= anneeNaissance($inscrit['DateNaissance']) ?></td>
                            <?php if ($avecEquipe): ?><td class="precision"><?= h($inscrit['NomEquipe']) ?></td><?php endif; ?>
                            <td class="centre"><?php if (h($inscrit['NumCategorie']) !== ''): ?><span class="categorie<?= $femme ? ' femme' : '' ?>"><?= h($inscrit['NumCategorie']) ?></span><?php endif; ?></td>
                        <?php endif; ?>
                        <?php if ($avecPaiement): ?><td class="colonne-icone"><?= iconesPaiement($inscrit, $parEtape) ?></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
    <?php endforeach; ?>
<?php endif; ?>

<script>
// Bouton de retour en haut
window.addEventListener('scroll', function () {
    document.getElementById('GoToTop').style.visibility = window.scrollY > 50 ? 'visible' : 'hidden';
});

// Recherche, sans tenir compte des accents ni des majuscules
(function () {
    const champ = document.getElementById('RechercheListe');
    if (!champ) { return; }

    function simplifier(texte) {
        return texte.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/\s+/g, ' ').trim();
    }

    const departs = [...document.querySelectorAll('.depart')].map(function (bloc) {
        const lignes = [...bloc.querySelectorAll('.inscrit')].map(function (ligne) {
            return { ligne: ligne, texte: simplifier(ligne.innerText) };
        });
        return { bloc: bloc, lignes: lignes };
    });

    function filtrer() {
        const mots = simplifier(champ.value).split(' ');
        let trouve = false;
        departs.forEach(function (depart) {
            let visible = false;
            depart.lignes.forEach(function (inscrit) {
                const correspond = mots.every(function (mot) { return inscrit.texte.includes(mot); });
                inscrit.ligne.hidden = !correspond;
                visible = visible || correspond;
            });
            depart.bloc.hidden = !visible;
            trouve = trouve || visible;
        });
        document.getElementById('AucunResultat').hidden = trouve;
    }
    champ.addEventListener('input', filtrer);
    filtrer();
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
