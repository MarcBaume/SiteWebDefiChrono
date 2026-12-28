<?php
/* Page affichée après un paiement Payrexx. Le statut « Payé » est enregistré par le webhook, jamais ici. */
require_once __DIR__ . "/../../includes/member-guard.php";
require_once __DIR__ . "/../../includes/member-header.php";
require_once __DIR__ . "/../../includes/MysqlConnect.php";
require_once __DIR__ . "/../../includes/dataRaceSelected.php";
require_once __DIR__ . "/../../includes/member-menu.php";

function h($texte): string
{
    return htmlspecialchars((string) $texte);
}

// Seulement les inscriptions du membre connecté
$reference    = $_GET['ID'] ?? '';
$inscriptions = [];
if (is_string($reference) && $reference !== '') {
    $stmt = $pdo->prepare('SELECT * FROM inscription WHERE OrderPayement = :reference AND Login = :login');
    $stmt->execute([
        'reference' => $reference,
        'login'     => $_SESSION['user']['login'],
    ]);
    $inscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$prixTotal = 0;
$toutPaye  = true;
foreach ($inscriptions as $inscription) {
    $prixTotal += (float) $inscription['Prix'];
    $toutPaye   = $toutPaye && $inscription['Payer'] === 'Payé';
}
?>
<div id="corps">
<img src="../../images/FilRougeInscription6.png" style="width: 100%" alt="">
<?php if (!$inscriptions): ?>
    <h3>Aucune inscription trouvée pour ce paiement.</h3>
    <p>Vos inscriptions sont visibles dans <a href="/pages/member/cart.php">Mes inscriptions</a>.</p>
<?php else: ?>
    <?php if ($toutPaye): ?>
        <h3>Merci, votre paiement est accepté : <?= h($_SESSION['user']['login']) ?></h3>
    <?php else: ?>
        <h3>Merci, votre paiement est en cours de validation : <?= h($_SESSION['user']['login']) ?></h3>
        <p>La confirmation peut prendre quelques instants. Vous recevrez un e-mail dès qu'elle est enregistrée.</p>
    <?php endif; ?>
    <div id="TableauResulat">
    <table>
        <tr>
            <th width="20%">Course</th>
            <th width="15%">Nom</th>
            <th width="15%">Prénom</th>
            <th width="15%">Parcours</th>
            <th width="15%">Catégorie</th>
            <th width="10%">Etape</th>
            <th width="10%">Prix</th>
        </tr>
        <?php foreach ($inscriptions as $inscription): ?>
            <tr>
                <td><?= h($inscription['course']) ?></td>
                <td><?= h($inscription['Nom']) ?></td>
                <td><?= h($inscription['Prenom']) ?></td>
                <td><?= h($inscription['parcours']) ?></td>
                <td><?= h($inscription['NomCategorie']) ?></td>
                <td><?= h($inscription['NbrEtape']) ?></td>
                <td><?= number_format((float) $inscription['Prix'], 2) ?> CHF</td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="6"><b>Total des inscriptions</b></td>
            <td><b><?= number_format($prixTotal, 2) ?> CHF</b></td>
        </tr>
    </table>
    </div>
<?php endif; ?>
</div>
</body>
</html>
