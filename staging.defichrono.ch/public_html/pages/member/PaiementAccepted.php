<?php
/* Page affichée après un paiement Payrexx, avec la facture. Le statut « Payé » est enregistré par le webhook, jamais ici. */
require_once __DIR__ . "/../../includes/member-guard.php";
require_once __DIR__ . "/../../includes/member-header.php";
require_once __DIR__ . "/../../includes/MysqlConnect.php";
require_once __DIR__ . "/../../includes/dataRaceSelected.php";
require_once __DIR__ . "/../../includes/member-menu.php";
require_once __DIR__ . "/../../includes/frais-paiement.php";

function h($texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Seulement les inscriptions payées en ligne par le membre connecté
$login        = $_SESSION['user']['login'];
$reference    = is_string($_GET['ID'] ?? null) ? $_GET['ID'] : '';
$inscriptions = [];
if ($reference !== '') {
    $stmt = $pdo->prepare("SELECT * FROM inscription
        WHERE OrderPayement = :reference AND Login = :login AND PayementOnLine = 'True' ORDER BY ID");
    $stmt->execute(['reference' => $reference, 'login' => $login]);
    $inscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$montants = montantsPaiement($inscriptions);
$nonPayes = array_filter($inscriptions, static fn($inscription) => $inscription['Payer'] !== 'Payé');
$toutPaye = $inscriptions && !$nonPayes;

// La référence se termine par la date et l'heure de la commande (voir cart.php)
$date = preg_match('/\d{14}$/', $reference, $fin) ? DateTime::createFromFormat('YmdHis', $fin[0]) : false;
$date = $date ? $date->format('d.m.Y') : '';

$lignes = array_map(static fn($inscription) => [
    'athlete'  => trim($inscription['Prenom'] . ' ' . $inscription['Nom']),
    'course'   => trim((string) $inscription['course']),
    'parcours' => implode(' · ', array_filter(array_map(
        static fn($nom) => trim((string) $inscription[$nom]),
        ['parcours', 'NomCategorie', 'NbrEtape']
    ), 'strlen')),
    'prix'     => prix((float) $inscription['Prix']),
], $inscriptions);
$libelleFrais = 'Frais de traitement (' . FRAIS_FIXES . ' CHF + ' . FRAIS_POURCENT . ' %)';
?>
<link rel="stylesheet" href="/css/membre.css?v=<?= filemtime(__DIR__ . '/../../css/membre.css') ?>">
<link rel="stylesheet" href="/css/panier.css?v=<?= filemtime(__DIR__ . '/../../css/panier.css') ?>">
<main class="page-membre">
    <img class="fil-rouge" src="/images/FilRougeInscription6.png" alt="">
    <?php if (!$inscriptions): ?>
        <p class="message-membre">Aucune inscription trouvée pour ce paiement. Vos inscriptions sont visibles dans <a href="/pages/member/cart.php">Mes inscriptions</a>.</p>
    <?php else: ?>
        <?php if ($toutPaye): ?>
            <p class="message-membre ok" role="status"><strong>Merci, votre paiement est accepté.</strong></p>
        <?php else: ?>
            <p class="message-membre" role="status"><strong>Merci, votre paiement est en cours de validation.</strong><br>
                Cela peut prendre quelques instants. La facture sera disponible ici dès que le paiement est confirmé.</p>
        <?php endif; ?>
        <section>
            <h1><?= $toutPaye ? 'Votre paiement' : 'Votre commande' ?></h1>
            <p class="conditions">N° <?= h($reference) ?><?= $date !== '' ? ' · ' . h($date) : '' ?></p>
            <div class="liste-inscriptions">
                <?php foreach ($lignes as $ligne): ?>
                    <div class="ligne-inscription">
                        <span class="infos-inscription">
                            <strong><?= h($ligne['athlete']) ?></strong>
                            <span><?= h($ligne['course']) ?></span>
                            <span><?= h($ligne['parcours']) ?></span>
                        </span>
                        <span class="prix-inscription"><strong><?= h($ligne['prix']) ?></strong></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <dl class="totaux">
                <dt>Prix total des inscriptions</dt><dd><?= h(prix($montants['inscriptions'])) ?></dd>
                <dt><?= h($libelleFrais) ?></dt><dd><?= h(prix($montants['frais'])) ?></dd>
                <dt class="total"><?= $toutPaye ? 'Total payé' : 'Total' ?></dt><dd class="total"><?= h(prix($montants['total'])) ?></dd>
            </dl>
            <p id="ErreurFacture" class="message-membre erreur" role="alert" hidden></p>
            <div class="boutons-panier">
                <a class="bouton-secondaire" href="/pages/member/cart.php">Mes inscriptions</a>
                <?php if ($toutPaye): ?>
                    <button type="button" id="BoutonFacture" class="bouton-principal"><i class="fa fa-file-pdf-o"></i>Télécharger la facture</button>
                <?php endif; ?>
            </div>
        </section>
        <script>
            window.FACTURE = <?= json_encode([
                'paye'         => $toutPaye,
                'numero'       => $reference,
                'date'         => $date,
                'client'       => $login,
                'lignes'       => $lignes,
                'inscriptions' => prix($montants['inscriptions']),
                'libelleFrais' => $libelleFrais,
                'frais'        => prix($montants['frais']),
                'total'        => prix($montants['total']),
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
        </script>
        <script src="/js/resultats-pdf.js?v=<?= filemtime(__DIR__ . '/../../js/resultats-pdf.js') ?>"></script>
        <script src="/js/facture.js?v=<?= filemtime(__DIR__ . '/../../js/facture.js') ?>"></script>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
