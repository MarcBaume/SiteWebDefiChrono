<?php
/* Administration : création et liste des codes de réduction d'une course (voir includes/codes-reduction.php) */
require_once __DIR__ . "/../../includes/member-guard.php";
require_once __DIR__ . "/../../includes/MysqlConnect.php";
require_once __DIR__ . "/../../includes/codes-reduction.php";

$idCourse  = (int) ($_GET['IdRace'] ?? 0);
$nomCourse = null;
foreach (coursesGerables($pdo, $_SESSION['user']) as $nom => $course) {
    if ((int) $course['ID'] === $idCourse) {
        $nomCourse = (string) $nom;
        $titre     = $course['Nom_Course'] . ' ' . substr((string) $course['Date'], 0, 4);
    }
}
if ($nomCourse === null) {
    header('Location: /');
    exit;
}

require_once __DIR__ . "/../../includes/member-header.php";
require_once __DIR__ . "/../../includes/member-menu.php";

$codes      = [];
$erreurBase = false;
try {
    $codes = listerCodes($pdo, $nomCourse);
} catch (Throwable $e) {
    error_log('Lecture des codes de réduction : ' . $e->getMessage());
    $erreurBase = true;
}
$libellesEtat = ['disponible' => 'Disponible', 'utilise' => 'Utilisé', 'expire' => 'Expiré'];
$nombreParEtat = array_count_values(array_column($codes, 'etat'));
$crees = max(0, (int) ($_GET['crees'] ?? 0));
?>
<link rel="stylesheet" href="/css/membre.css?v=<?= filemtime(__DIR__ . '/../../css/membre.css') ?>">
<link rel="stylesheet" href="/css/codes-reduction.css?v=<?= filemtime(__DIR__ . '/../../css/codes-reduction.css') ?>">
<main class="page-membre">
    <div class="titre-membre">
        <h1>Codes de réduction · <?= echapper($titre) ?></h1>
        <a class="bouton-secondaire" href="/pages/admin/index.php"><i class="fa fa-chevron-left"></i>Courses</a>
    </div>

    <?php if ($crees > 0): ?>
        <p class="message-membre ok" role="status"><?= $crees > 1 ? "$crees codes créés." : 'Code créé.' ?></p>
    <?php endif; ?>
    <?php if ($erreurBase): ?>
        <p class="message-membre erreur" role="alert">Les codes existants ne peuvent pas être lus.</p>
    <?php endif; ?>

    <form id="FormCode" class="form-code" data-id-course="<?= $idCourse ?>">
        <input type="hidden" name="NomCourse" value="<?= echapper($nomCourse) ?>">

        <fieldset>
            <legend>Qui peut l'utiliser ?</legend>
            <div class="options-code">
                <label><input type="radio" name="TypeCode" value="aleatoire" checked><span><strong>Codes différents</strong>Un code par personne, impossible à deviner</span></label>
                <label><input type="radio" name="TypeCode" value="commun"><span><strong>Même code pour tous</strong>Utilisable un nombre de fois limité</span></label>
                <label><input type="radio" name="TypeCode" value="personne"><span><strong>Une seule personne</strong>Vérifié avec son nom et son prénom</span></label>
            </div>
        </fieldset>

        <fieldset>
            <legend>Réduction</legend>
            <div class="options-code">
                <label><input type="radio" name="TypeValeur" value="chf" checked><span><strong>Francs</strong></span></label>
                <label><input type="radio" name="TypeValeur" value="pourcent"><span><strong>Pour-cent</strong></span></label>
                <label><input type="radio" name="TypeValeur" value="etapes"><span><strong>Étapes offertes</strong></span></label>
            </div>
        </fieldset>

        <div class="champs-code">
            <label><span id="LibelleValeur">Montant en CHF</span><input type="number" name="Valeur" id="Valeur" required></label>
            <label><span id="LibelleCode">Début du code (facultatif)</span><input type="text" name="Code" id="Code" maxlength="40" pattern="[^;]*" autocomplete="off"></label>
            <label data-pour="aleatoire commun"><span id="LibelleNombre">Nombre de codes</span><input type="number" name="NbrCode" id="NbrCode" min="1" max="<?= NOMBRE_CODES_MAX ?>" value="1" required></label>
            <label data-pour="personne"><span>Nom</span><input type="text" name="NomCode" required></label>
            <label data-pour="personne"><span>Prénom</span><input type="text" name="PrenomCode" required></label>
            <label><span>Valable jusqu'au (vide : sans limite)</span><input type="datetime-local" name="DateLimit"></label>
        </div>

        <p class="resume-code" id="Resume" aria-live="polite"></p>
        <p class="message-membre erreur" id="ErreurCode" role="alert" hidden></p>
        <button type="submit" class="bouton-principal"><i class="fa fa-plus"></i><span>Créer</span></button>
    </form>

    <?php if ($codes === [] && !$erreurBase): ?>
        <p class="message-membre">Aucun code pour cette course.</p>
    <?php elseif ($codes !== []): ?>
        <div class="outils-codes">
            <input type="search" id="RechercheCode" placeholder="Code ou nom..." aria-label="Rechercher un code ou un nom">
            <select id="FiltreEtat" aria-label="Filtrer les codes">
                <option value="">Tous (<?= count($codes) ?>)</option>
                <?php foreach ($libellesEtat as $etat => $libelle): ?>
                    <option value="<?= $etat ?>"><?= $libelle ?>s (<?= $nombreParEtat[$etat] ?? 0 ?>)</option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="bouton-secondaire" id="ExporterCodes"><i class="fa fa-download"></i>Excel (CSV)</button>
        </div>
        <table class="tableau-codes" id="TableauCodes" data-fichier="Codes <?= echapper($titre) ?>.csv">
            <thead><tr><th>Code</th><th>Réduction</th><th>Réservé à</th><th>Valable jusqu'au</th><th>Utilisé</th><th>État</th></tr></thead>
            <tbody>
                <?php foreach ($codes as $code): ?>
                    <tr data-etat="<?= $code['etat'] ?>">
                        <td class="code"><?= echapper($code['code']) ?></td>
                        <td><?= echapper($code['reduction']) ?></td>
                        <td><?= echapper($code['personne']) ?></td>
                        <td><?= $code['dateLimit'] === null ? 'Sans limite' : date('d.m.Y H:i', strtotime($code['dateLimit'])) ?></td>
                        <td><?= $code['utilises'] ?> sur <?= $code['total'] ?></td>
                        <td><span class="etat-code <?= $code['etat'] ?>"><?= $libellesEtat[$code['etat']] ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="message-membre" id="AucunCode" hidden>Aucun code trouvé.</p>
    <?php endif; ?>
</main>
<script src="/js/codes-reduction.js?v=<?= filemtime(__DIR__ . '/../../js/codes-reduction.js') ?>"></script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
