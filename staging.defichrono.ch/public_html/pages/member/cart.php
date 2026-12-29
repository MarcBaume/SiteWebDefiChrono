<?php
/* Mes inscriptions : panier à payer en ligne, paiements sur place ou par IBAN, inscriptions effectuées */
require_once __DIR__ . "/../../includes/member-guard.php";
require_once __DIR__ . "/../../includes/member-header.php";
require_once __DIR__ . "/../../includes/MysqlConnect.php";
require_once __DIR__ . "/../../includes/dataRaceSelected.php";
require_once __DIR__ . "/../../includes/member-menu.php";
require_once __DIR__ . "/../../includes/frais-paiement.php";

const STATUTS_A_PAYER        = ['En Attente', 'cancelled', 'declined', 'refunded'];
const STATUTS_SUPPRIMABLES   = ['En Attente', 'Sur Place', 'Refusé'];
const DISCIPLINES_JURA_DEFI  = [1 => 'Roller', 'Course à pied', 'Natation', 'Course de montagne', 'Vélo de course', 'VTT'];
const TYPES_EQUIPE           = ['0' => 'Sans', '1' => 'Equipe', '2' => 'Duo'];

function h($texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

/** « Adultes · 10 km · Option » sans les parties vides */
function resume(array $inscription): string
{
    $parties = array_map(
        static fn($nom) => trim((string) $inscription[$nom]),
        ['parcours', 'NomCategorie', 'NbrEtape']
    );
    return implode(' · ', array_filter($parties, static fn($partie) => $partie !== ''));
}

/** Tout ce qui s'affiche quand on ouvre une inscription : libellé => valeur, sans les valeurs vides */
function detailsInscription(array $inscription): array
{
    $details = [
        "Date d'inscription"      => $inscription['Date'],
        "N° d'ordre de paiement"  => $inscription['OrderPayement'],
        'Adresse'                 => $inscription['adresse'],
        'Localité'                => $inscription['npa'] . ' ' . $inscription['localite'],
        'Année de naissance'      => $inscription['DateNaissance'],
        'Sexe'                    => $inscription['sexe'],
        'E-mail'                  => $inscription['mail'],
        'Club'                    => $inscription['club'],
        'Départ'                  => $inscription['NomDepart'],
        'N° de catégorie'         => $inscription['NumCategorie'],
        "Type d'équipe"           => TYPES_EQUIPE[(string) $inscription['TypeEquipe']] ?? $inscription['TypeEquipe'],
        "Nom d'équipe"            => $inscription['NomEquipe'],
        'Prix souvenir'           => implode(', ', array_filter(explode('-', (string) $inscription['PrixSouvenir']))),
    ];
    foreach (DISCIPLINES_JURA_DEFI as $numero => $discipline) {
        if (strlen((string) $inscription['NomDisc' . $numero]) > 1) {
            $libelle = !empty($inscription['JuraDefi']) ? $discipline : 'Coureur ' . $numero;
            $details[$libelle] = $inscription['PrenomDisc' . $numero] . ' ' . $inscription['NomDisc' . $numero];
        }
    }
    return array_filter(
        array_map(static fn($valeur) => trim((string) $valeur), $details),
        static fn($valeur) => $valeur !== ''
    );
}

function afficherLigne(array $inscription, bool $avecStatut, bool $supprimable): void
{
    $nom = $inscription['Prenom'] . ' ' . $inscription['Nom'];
    ?>
    <div class="ligne-inscription">
        <span class="infos-inscription">
            <strong><?= h($nom) ?></strong>
            <span><?= h($inscription['course']) ?></span>
            <span><?= h(resume($inscription)) ?></span>
        </span>
        <span class="prix-inscription">
            <strong><?= h(prix((float) $inscription['Prix'])) ?></strong>
            <?php if ($avecStatut): ?><span><?= h($inscription['Payer']) ?></span><?php endif; ?>
        </span>
        <?php if ($supprimable): ?>
            <button type="button" class="supprimer-inscription" data-id="<?= (int) $inscription['ID'] ?>"
                data-nom="<?= h($nom) ?>" aria-label="Supprimer l'inscription de <?= h($nom) ?>"><i class="fa fa-trash"></i></button>
        <?php endif; ?>
    </div>
    <?php
}

$login = $_SESSION['user']['login'];
$stmt  = $pdo->prepare('SELECT * FROM inscription WHERE Login = :login ORDER BY ID');
$stmt->execute(['login' => $login]);

$aPayer     = []; // paiement en ligne, pas encore payé
$surPlace   = []; // paiement sur place ou par IBAN
$effectuees = []; // tout ce qui n'attend plus de paiement
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $inscription) {
    $enLigne  = strtolower((string) $inscription['PayementOnLine']);
    $enAttente = in_array($inscription['Payer'], STATUTS_A_PAYER, true);

    if ($enLigne === 'true' && $enAttente) {
        $aPayer[] = $inscription;
    }
    if ($enLigne === 'false' || $enLigne === '0') {
        $surPlace[] = $inscription;
    }
    if (!$enAttente) {
        $effectuees[] = $inscription;
    }
}
$effectuees = array_reverse($effectuees); // la plus récente en premier

$montants = montantsPaiement($aPayer);

// Référence retrouvée par le webhook Payrexx quand le paiement est confirmé
$prenomLogin = explode('@', $login)[0];
$reference   = $aPayer ? $prenomLogin . end($aPayer)['course'] . date('YmdHis') : '';
?>
<link rel="stylesheet" href="/css/membre.css?v=<?= filemtime(__DIR__ . '/../../css/membre.css') ?>">
<link rel="stylesheet" href="/css/panier.css?v=<?= filemtime(__DIR__ . '/../../css/panier.css') ?>">
<main class="page-membre">
    <p id="ErreurPanier" class="message-membre erreur" role="alert" hidden></p>

    <?php if ($aPayer): ?>
        <img class="fil-rouge" src="/images/FilRougeInscription5.png" alt="">
        <section>
            <h1>À payer en ligne</h1>
            <div class="liste-inscriptions">
                <?php foreach ($aPayer as $inscription) {
                    afficherLigne($inscription, false, true);
                } ?>
            </div>
            <dl class="totaux">
                <dt>Prix total des inscriptions</dt><dd><?= h(prix($montants['inscriptions'])) ?></dd>
                <dt>Frais de traitement (<?= FRAIS_FIXES ?> CHF + <?= FRAIS_POURCENT ?> %)</dt><dd><?= h(prix($montants['frais'])) ?></dd>
                <dt class="total">Total</dt><dd class="total"><?= h(prix($montants['total'])) ?></dd>
            </dl>
            <div class="boutons-panier">
                <?php if ($IdRace > 0 && isset($NOM_COURSE)): ?>
                    <a class="bouton-secondaire" href="/pages/formulaire.php?IdRace=<?= (int) $IdRace ?>"><i class="fa fa-plus"></i>Ajouter une inscription à <?= h($NOM_COURSE) ?></a>
                <?php endif; ?>
                <button type="button" id="BoutonPayer" class="bouton-principal"><i class="fa fa-shopping-cart"></i>Payer <?= h(prix($montants['total'])) ?></button>
            </div>
            <!-- Lien invisible ouvert par la fenêtre de paiement Payrexx -->
            <div id="LienPayrexx" class="payrexx-modal-window" hidden></div>
            <div class="conditions">
                <p>Vos inscriptions seront validées quand le paiement sera effectué.</p>
                <p>Le paiement sera remboursé seulement sur présentation d'un certificat médical, à transmettre par e-mail à info@juradefichrono.ch.</p>
                <p>Le paiement est certifié seulement avec l'e-mail de la société « Payrexx ».</p>
                <p>Il est possible qu'après votre paiement, l'inscription ne soit pas immédiatement validée. Quand elle sera validée par la banque, elle apparaîtra sur la liste de départ.</p>
            </div>
        </section>
    <?php else: ?>
        <p class="message-membre">Votre panier est vide.</p>
    <?php endif; ?>

    <?php if ($surPlace): ?>
        <section>
            <h2>Paiement sur place ou par IBAN, selon les conditions de l'organisateur</h2>
            <div class="liste-inscriptions">
                <?php foreach ($surPlace as $inscription) {
                    afficherLigne($inscription, true, in_array($inscription['Payer'], STATUTS_SUPPRIMABLES, true));
                } ?>
            </div>
            <p class="conditions">Vos inscriptions sont enregistrées, le paiement s'effectue sur place ou par IBAN.</p>
        </section>
    <?php endif; ?>

    <?php if ($effectuees): ?>
        <section>
            <h2>Inscriptions effectuées</h2>
            <?php foreach ($effectuees as $inscription): ?>
                <details class="inscription-effectuee">
                    <summary class="ligne-inscription">
                        <span class="infos-inscription">
                            <strong><?= h($inscription['Prenom'] . ' ' . $inscription['Nom']) ?></strong>
                            <span><?= h($inscription['course']) ?></span>
                            <span><?= h(resume($inscription)) ?></span>
                        </span>
                        <span class="statut<?= in_array($inscription['Payer'], ['Payé', 'Bon'], true) ? ' ok' : '' ?>"><?= h($inscription['Payer']) ?></span>
                        <i class="fa fa-chevron-down"></i>
                    </summary>
                    <dl class="details-inscription">
                        <?php foreach (detailsInscription($inscription) as $libelle => $valeur): ?>
                            <div><dt><?= h($libelle) ?></dt><dd><?= h($valeur) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                    <?php if (strtolower((string) $inscription['PayementOnLine']) === 'true' && $inscription['Payer'] === 'Payé' && $inscription['OrderPayement']): ?>
                        <a class="bouton-secondaire lien-facture" href="/pages/member/PaiementAccepted.php?ID=<?= h(rawurlencode($inscription['OrderPayement'])) ?>"><i class="fa fa-file-pdf-o"></i>Facture</a>
                    <?php endif; ?>
                </details>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
<script>
    window.PANIER = <?= json_encode([
        'login'     => $login,
        'prenom'    => $prenomLogin,
        'reference' => $reference,
        'total'     => $montants['total'],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
</script>
<script src="/js/panier.js?v=<?= filemtime(__DIR__ . '/../../js/panier.js') ?>"></script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
