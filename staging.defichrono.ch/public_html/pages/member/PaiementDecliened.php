<?php
/* Page affichée quand un paiement Payrexx n'a pas abouti. */
require_once __DIR__ . "/../../includes/member-guard.php";
require_once __DIR__ . "/../../includes/member-header.php";
require_once __DIR__ . "/../../includes/MysqlConnect.php";
require_once __DIR__ . "/../../includes/dataRaceSelected.php";
require_once __DIR__ . "/../../includes/member-menu.php";

$login     = htmlspecialchars((string) $_SESSION['user']['login']);
$enAttente = in_array($_GET['StatusPaiement'] ?? '', ['waiting', 'reserved'], true);
?>
<div id="corps">
<?php if ($enAttente): ?>
    <h3>Votre demande de paiement d'inscriptions a été prise en compte : <?= $login ?></h3>
    <p>Vos inscriptions seront mises à jour dès que votre paiement sera validé.</p>
<?php else: ?>
    <h3>Malheureusement, votre paiement a été refusé : <?= $login ?></h3>
    <p>Vous pouvez réessayer depuis <a href="/pages/member/cart.php">Mes inscriptions</a>.</p>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
