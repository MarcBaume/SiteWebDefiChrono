<?php
/* Mes résultats : choix d'un athlète du compte, puis ses résultats par course (voir js/resultats-membre.js) */
require_once __DIR__ . "/../../includes/member-guard.php";
require_once __DIR__ . "/../../includes/member-header.php";
require_once __DIR__ . "/../../includes/MysqlConnect.php";
require_once __DIR__ . "/../../includes/member-menu.php";

function h($texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

$stmt = $pdo->prepare('SELECT * FROM Membres WHERE LoginCompte = :login ORDER BY Nom, Prenom');
$stmt->execute(['login' => $_SESSION['user']['login']]);
$athletes = array_map('array_change_key_case', $stmt->fetchAll(PDO::FETCH_ASSOC));
?>
<link rel="stylesheet" href="/css/membre.css?v=<?= filemtime(__DIR__ . '/../../css/membre.css') ?>">
<link rel="stylesheet" href="/css/resultats-membre.css?v=<?= filemtime(__DIR__ . '/../../css/resultats-membre.css') ?>">
<main class="page-membre">
    <div class="titre-membre">
        <h1>Mes résultats</h1>
    </div>

    <?php if (!$athletes): ?>
        <p class="message-membre">Aucun athlète dans ce compte. Ajoutez-en un dans <a href="/pages/member/index.php">Mes athlètes</a> pour voir ses résultats.</p>
    <?php endif; ?>

    <div class="liste-athletes">
        <?php foreach ($athletes as $athlete): ?>
            <?php $annee = (int) $athlete['datenaissance'] > 0 ? substr($athlete['datenaissance'], 0, 4) : ''; ?>
            <button type="button" class="carte-athlete<?= $athlete['sexe'] === 'D' ? ' femme' : '' ?>" data-id="<?= (int) $athlete['id'] ?>" data-nom="<?= h($athlete['prenom'] . ' ' . $athlete['nom']) ?>" aria-pressed="false">
                <span class="avatar"><i class="fa fa-user"></i></span>
                <span class="infos-athlete">
                    <strong><?= h($athlete['prenom'] . ' ' . $athlete['nom']) ?></strong>
                    <span><?= h(implode(' · ', array_filter([$annee, $athlete['localite'], $athlete['club']]))) ?></span>
                </span>
                <i class="fa fa-trophy"></i>
            </button>
        <?php endforeach; ?>
    </div>

    <section id="ResultatsAthlete" aria-live="polite" hidden>
        <div class="entete-resultats">
            <h2 id="TitreResultats"></h2>
            <div id="NiveauAthlete" class="niveau-athlete" hidden>
                <p class="titre-niveau"><i class="fa fa-trophy"></i><span>Classement Défi Chrono</span></p>
                <strong id="PlaceNiveau" class="place-niveau"></strong>
                <span id="TotalNiveau" class="total-niveau"></span>
                <a id="LienClassement" href="/pages/member/classement.php">en savoir plus</a>
            </div>
        </div>
        <p id="MessageResultats" class="message-membre" hidden></p>
        <div id="ListeResultats"></div>
    </section>
</main>
<script src="/js/resultats-pdf.js?v=<?= filemtime(__DIR__ . '/../../js/resultats-pdf.js') ?>"></script>
<script src="/js/diplome.js?v=<?= filemtime(__DIR__ . '/../../js/diplome.js') ?>"></script>
<script src="/js/resultats-membre.js?v=<?= filemtime(__DIR__ . '/../../js/resultats-membre.js') ?>"></script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
