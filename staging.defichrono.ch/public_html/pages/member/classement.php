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

/** « BCJ Challenge2026 », étape 2 => ['BCJ Challenge 2026', 'Course à pied · Étape 2 · 13.05.2026'] */
function titreEtapeClassement(array $ligne): array
{
    $precisions = array_unique([nomSansNumero(trim($ligne['parcours'])), nomSansNumero(trim($ligne['depart']))]);
    $etape      = trim((string) $ligne['etape']);
    $precisions[] = $etape === '99' ? 'Général' : (ctype_digit($etape) ? "Étape $etape" : $etape);
    // Sans date connue, dateResultat() donne le 1er juillet : on ne l'affiche pas
    if (!str_ends_with($ligne['date'], '-07-01')) {
        $precisions[] = date('d.m.Y', strtotime($ligne['date']));
    }
    return [
        preg_replace('/\s*(\d{4})$/', ' $1', trim($ligne['course'])),
        implode(' · ', array_filter($precisions, fn($texte) => $texte !== '')),
    ];
}

// Détail des coureurs, affiché par js/classement.js. Les étapes et les types sont écrits une seule fois.
$details = ['points' => POINTS_COURSE, 'etapes' => [], 'types' => [], 'coureurs' => []];
$numerosEtapes = $numerosTypes = [];
foreach ($classement as $cle => &$athlete) {
    // Le détail d'un mineur permettrait de le reconnaître : il reste caché comme son nom
    $athlete['visible'] = isset($mesAthletes[$cle]) || (int) date('Y') - $athlete['annee'] >= AGE_NOM_VISIBLE;
    if (!$athlete['visible']) {
        continue;
    }
    usort($athlete['detail'], fn($a, $b) => [$b['ligne']['date'], $b['ligne']['etape']] <=> [$a['ligne']['date'], $a['ligne']['etape']]);
    $courses = [];
    foreach ($athlete['detail'] as $course) {
        $ligne    = $course['ligne'];
        $cleEtape = cleClassement($ligne, false);
        if (!isset($numerosEtapes[$cleEtape])) {
            $numerosEtapes[$cleEtape] = count($details['etapes']);
            $details['etapes'][]      = titreEtapeClassement($ligne);
        }
        if (!isset($numerosTypes[$ligne['type']])) {
            $numerosTypes[$ligne['type']] = count($details['types']);
            $details['types'][]          = trim($ligne['type']);
        }
        // Sans classement individuel (duo, équipe), pas de rang
        $courses[] = [
            $numerosEtapes[$cleEtape],
            $numerosTypes[$ligne['type']],
            $course['priorite'] > 0 ? (int) $ligne['place'] : 0,
            $course['classes'],
            trim((string) $ligne['temps']),
            $course['bonus'],
        ];
    }
    $athlete['numero'] = count($details['coureurs']);
    $details['coureurs'][] = $courses;
}
unset($athlete);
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
        <p>Clique sur un coureur pour voir ses courses. Le nom et les courses des moins de <?= AGE_NOM_VISIBLE ?> ans ne sont pas affichés.</p>
    </section>

    <?php if ($erreur): ?>
        <p class="message-membre erreur" role="alert">Le classement ne peut pas être affiché pour le moment.</p>
    <?php elseif (!$classement): ?>
        <p class="message-membre">Aucun athlète classé pour le moment.</p>
    <?php else: ?>
        <?php if ($choix && !isset($classement[$cleChoix])): ?>
            <p class="message-membre"><?= h($choix['nom']) ?> n'est pas encore classé : aucune course trouvée ces 12 derniers mois.</p>
        <?php endif; ?>
        <div class="recherche-classement">
            <i class="fa fa-search"></i>
            <input type="search" id="RechercheClassement" placeholder="Nom / prénom recherché..." aria-label="Chercher un coureur" autocomplete="off">
        </div>
        <p id="AucunCoureur" class="message-membre" role="status" hidden>Aucune personne trouvée</p>
        <div id="CadreClassement" class="cadre-classement" tabindex="0">
            <table class="tableau-classement">
                <thead>
                    <tr>
                        <th>Rang</th>
                        <th><?= count($classement) ?> coureur<?= count($classement) > 1 ? 's' : '' ?></th>
                        <th>Points</th>
                        <th><img src="/images/Defi_StartBlanc.svg" alt="Courses" title="Courses terminées"></th>
                        <th><img src="/images/Defi_PodiumBlanc.svg" alt="Podiums" title="Podiums"></th>
                        <th aria-label="Détail"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classement as $cle => $athlete): ?>
                        <?php $nom = $athlete['prenom'] . ' ' . $athlete['nom']; ?>
                        <tr<?= $cle === $cleChoix ? ' class="choisi" aria-current="true"' : (isset($mesAthletes[$cle]) ? ' class="mien"' : '') ?><?= $athlete['visible'] ? ' data-detail="' . $athlete['numero'] . '"' : '' ?>>
                            <td><?= $athlete['place'] ?></td>
                            <td><?= $athlete['visible'] ? h($nom) : '<em>Moins de ' . AGE_NOM_VISIBLE . ' ans</em>' ?></td>
                            <td><?= $athlete['points'] ?></td>
                            <td><?= $athlete['courses'] ?></td>
                            <td><?= $athlete['podiums'] ?></td>
                            <td><?php if ($athlete['visible']): ?><button type="button" class="bouton-detail" aria-expanded="false" aria-label="Détail de <?= h($nom) ?>"><i class="fa fa-chevron-down"></i></button><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<script>
    window.DETAILS_CLASSEMENT = <?= json_encode($details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
</script>
<script src="/js/classement.js?v=<?= filemtime(__DIR__ . '/../../js/classement.js') ?>"></script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
