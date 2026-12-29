<?php
/* Administration : copie les résultats JSON d'une course dans la base de données (voir includes/import-resultats.php) */
require_once __DIR__ . "/../../includes/member-guard.php";
// Administrateurs du site ; un organisateur (compte lié à une entreprise) n'importe pas les courses des autres
$niveauCompte = $_SESSION['user']['niveau'] ?? null;
if (!in_array($niveauCompte, [4], true) ) {
    header('Location: /');
    exit;
}
require_once __DIR__ . "/../../includes/member-header.php";
require_once __DIR__ . "/../../includes/member-menu.php";
require_once __DIR__ . "/../../includes/import-resultats.php";

$courses = coursesAvecResultats();
$choix   = $_SERVER['REQUEST_METHOD'] === 'POST' && is_string($_POST['course'] ?? null) ? $_POST['course'] : '';
$rapport = null;
// Seul un dossier de la liste est accepté
if (isset($courses[$choix])) {
    set_time_limit(180);
    $rapport = importerCourse($pdo, $choix);
}

$dejaImportees = [];
$erreurBase    = false;
try {
    $dejaImportees = $pdo->query('SELECT Course, COUNT(*) FROM Resultat GROUP BY Course')->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Throwable $e) {
    error_log('Lecture de la table Resultat : ' . $e->getMessage());
    $erreurBase = true;
}
$erreurs = $rapport === null ? 0 : count(array_filter(array_column($rapport, 'erreur')));
?>
<link rel="stylesheet" href="/css/membre.css?v=<?= filemtime(__DIR__ . '/../../css/membre.css') ?>">
<link rel="stylesheet" href="/css/import-resultats.css?v=<?= filemtime(__DIR__ . '/../../css/import-resultats.css') ?>">
<main class="page-membre">
    <div class="titre-membre">
        <h1>Importer les résultats</h1>
    </div>
    <p class="message-membre">L'import copie les résultats d'une course dans la base de données, pour la page « Mes résultats ». Vous pouvez le relancer : les anciennes lignes sont remplacées.</p>

    <?php if ($erreurBase): ?>
        <p class="message-membre erreur" role="alert">La table Resultat ne peut pas être lue.</p>
    <?php endif; ?>

    <?php if ($rapport !== null): ?>
        <p class="message-membre <?= $erreurs === 0 ? 'ok' : 'erreur' ?>" role="status">
            <?= echapper($choix) ?> : <?= array_sum(array_column($rapport, 'lignes')) ?> lignes enregistrées<?= $erreurs === 0 ? '.' : ", $erreurs étape(s) non importée(s)." ?>
        </p>
        <table class="tableau-import">
            <thead><tr><th>Départ</th><th>Étape</th><th>Coureurs</th><th>Lignes</th><th>Ignorés</th></tr></thead>
            <tbody>
                <?php foreach ($rapport as $bilan): ?>
                    <tr>
                        <td><?= echapper(implode(' · ', array_unique([nomSansNumero($bilan['parcours']), nomSansNumero($bilan['depart'])]))) ?></td>
                        <td><?= $bilan['etape'] === ETAPE_GENERAL ? 'Général' : (int) $bilan['etape'] ?></td>
                        <?php if ($bilan['erreur'] !== ''): ?>
                            <td colspan="3" class="erreur-import"><?= echapper($bilan['erreur']) ?></td>
                        <?php else: ?>
                            <td><?= $bilan['coureurs'] ?></td><td><?= $bilan['lignes'] ?></td><td><?= $bilan['ignores'] ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="note-import">Ignorés : coureurs sans nom, sans année de naissance ou sans rang.</p>
    <?php endif; ?>

    <?php if (!$courses): ?>
        <p class="message-membre">Aucune course avec des résultats JSON.</p>
    <?php endif; ?>
    <?php foreach ($courses as $course => $nombre): ?>
        <form method="post" class="course-import">
            <input type="hidden" name="course" value="<?= echapper($course) ?>">
            <span class="infos-athlete">
                <strong><?= echapper(preg_replace('/\s*(\d{4})$/', ' $1', $course)) ?></strong>
                <span><?= $nombre ?> classement<?= $nombre > 1 ? 's' : '' ?> à importer · <?= isset($dejaImportees[$course]) ? $dejaImportees[$course] . ' lignes en base' : 'pas encore en base' ?></span>
            </span>
            <button type="submit" class="<?= isset($dejaImportees[$course]) ? 'bouton-secondaire' : 'bouton-principal' ?>"><i class="fa fa-download"></i><?= isset($dejaImportees[$course]) ? 'Réimporter' : 'Importer' ?></button>
        </form>
    <?php endforeach; ?>
</main>
<script>
    // Un seul import à la fois
    document.querySelectorAll('.course-import').forEach(function (formulaire) {
        formulaire.addEventListener('submit', function () {
            document.querySelectorAll('.course-import button').forEach(function (bouton) { bouton.disabled = true; });
            formulaire.querySelector('button').textContent = 'Import en cours...';
        });
    });
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
