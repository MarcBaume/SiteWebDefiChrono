<?php
/* Classement Défi Chrono : tous les athlètes des 12 derniers mois ; la ligne de l'athlète choisi est sélectionnée */
require_once __DIR__ . "/../../includes/member-guard.php";
require_once __DIR__ . "/../../includes/member-header.php";
require_once __DIR__ . "/../../includes/MysqlConnect.php";
require_once __DIR__ . "/../../includes/member-menu.php";
require_once __DIR__ . "/../../includes/niveau-athlete.php";

const AGE_NOM_VISIBLE = 18; // plus jeune : le nom n'est pas affiché, sauf pour son propre compte

function h($texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Athlètes de ce compte : [cleAthlete => ['id', 'nom']]
$stmt = $pdo->prepare('SELECT ID, Nom, Prenom, DateNaissance FROM Membres WHERE LoginCompte = :login ORDER BY Nom, Prenom');
$stmt->execute(['login' => $_SESSION['user']['login']]);
$mesAthletes = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $membre) {
    $cle = cleAthlete((string) $membre['Nom'], (string) $membre['Prenom'], substr((string) $membre['DateNaissance'], 0, 4));
    $mesAthletes[$cle] = ['id' => (int) $membre['ID'], 'nom' => $membre['Prenom'] . ' ' . $membre['Nom']];
}

$classement = [];
$erreur     = false;
try {
    $classement = classementAthletes($pdo);
} catch (Throwable $e) {
    error_log('Classement des athlètes : ' . $e->getMessage());
    $erreur = true;
}

// L'athlète demandé, seulement s'il est dans ce compte ; sinon le mieux classé du compte
$demande  = is_string($_GET['athlete'] ?? null) ? (int) $_GET['athlete'] : 0;
$cleChoix = array_key_first(array_filter($mesAthletes, fn($athlete) => $athlete['id'] === $demande))
    ?? array_key_first(array_intersect_key($classement, $mesAthletes))
    ?? array_key_first($mesAthletes);
$choix = $mesAthletes[$cleChoix ?? ''] ?? null;
?>
<link rel="stylesheet" href="/css/membre.css?v=<?= filemtime(__DIR__ . '/../../css/membre.css') ?>">
<link rel="stylesheet" href="/css/classement.css?v=<?= filemtime(__DIR__ . '/../../css/classement.css') ?>">
<main class="page-membre">
    <a class="retour-resultats" href="/pages/member/result-for-member.php<?= $choix ? '#athlete-' . $choix['id'] : '' ?>"><i class="fa fa-chevron-left"></i> Mes résultats</a>
    <div class="titre-membre">
        <h1>Classement Défi Chrono</h1>
    </div>

    <section class="explication-classement">
        <h2>Comment ça marche ?</h2>
        <p>Le classement compare les points de tous les athlètes qui ont couru avec Défi Chrono ces 12 derniers mois.</p>
        <table>
            <tr><th>Course ou étape terminée</th><td><?= POINTS_COURSE ?> points</td></tr>
            <tr><th>Rang dans la première moitié</th><td>+ <?= BONUS_PREMIERE_MOITIE ?></td></tr>
            <tr><th>Rang dans le premier quart</th><td>+ <?= BONUS_PREMIER_QUART ?></td></tr>
            <tr><th>Podium</th><td>+ <?= BONUS_PODIUM ?></td></tr>
        </table>
        <p>Seul le meilleur bonus compte. Le rang est celui de la catégorie. S'il y a moins de <?= CLASSES_MINIMUM ?> classés, c'est celui des hommes ou des femmes, puis le scratch. Le classement général ne compte pas en plus de ses étapes.</p>
        <p>Le nom des moins de <?= AGE_NOM_VISIBLE ?> ans n'est pas affiché.</p>
    </section>

    <?php if ($erreur): ?>
        <p class="message-membre erreur" role="alert">Le classement ne peut pas être affiché pour le moment.</p>
    <?php elseif (!$classement): ?>
        <p class="message-membre">Aucun athlète classé pour le moment.</p>
    <?php else: ?>
        <?php if ($choix && !isset($classement[$cleChoix])): ?>
            <p class="message-membre"><?= h($choix['nom']) ?> n'est pas encore classé : aucune course trouvée ces 12 derniers mois.</p>
        <?php endif; ?>
        <div id="CadreClassement" class="cadre-classement" tabindex="0">
            <table class="tableau-classement">
                <thead>
                    <tr>
                        <th>Rang</th>
                        <th><?= count($classement) ?> coureur<?= count($classement) > 1 ? 's' : '' ?></th>
                        <th>Points</th>
                        <th><img src="/images/Defi_StartBlanc.svg" alt="Courses" title="Courses terminées"></th>
                        <th><img src="/images/Defi_PodiumBlanc.svg" alt="Podiums" title="Podiums"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classement as $cle => $athlete): ?>
                        <?php
                        $aMoi    = isset($mesAthletes[$cle]);
                        $visible = $aMoi || (int) date('Y') - $athlete['annee'] >= AGE_NOM_VISIBLE;
                        ?>
                        <tr<?= $cle === $cleChoix ? ' class="choisi" aria-current="true"' : ($aMoi ? ' class="mien"' : '') ?>>
                            <td><?= $athlete['place'] ?></td>
                            <td><?= $visible ? h($athlete['prenom'] . ' ' . $athlete['nom']) : '<em>Moins de ' . AGE_NOM_VISIBLE . ' ans</em>' ?></td>
                            <td><?= $athlete['points'] ?></td>
                            <td><?= $athlete['courses'] ?></td>
                            <td><?= $athlete['podiums'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<script>
    // Place la ligne choisie au milieu du tableau
    (function () {
        const cadre = document.getElementById('CadreClassement');
        const ligne = cadre && cadre.querySelector('.choisi');
        if (ligne) { cadre.scrollTop = ligne.offsetTop - (cadre.clientHeight - ligne.offsetHeight) / 2; }
    })();
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
