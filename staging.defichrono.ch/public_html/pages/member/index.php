<?php
/* Mon compte : liste des athlètes, ajout, modification et suppression */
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

// Seulement ce dont le formulaire a besoin
$athletes = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $membre) {
    $membre = array_change_key_case($membre);
    $annee  = (string) $membre['datenaissance'];
    $athletes[] = [
        'ID'            => (int) $membre['id'],
        'nom'           => (string) $membre['nom'],
        'prenom'        => (string) $membre['prenom'],
        'email'         => (string) $membre['mail'],
        'adresse'       => (string) $membre['adresse'],
        'zip'           => (string) $membre['npa'],
        'ville'         => (string) $membre['localite'],
        'pays'          => (string) $membre['pays'],
        'dateNaissance' => (int) $annee > 0 ? substr($annee, 0, 4) : '',
        'club'          => (string) $membre['club'],
        'sexe'          => (string) $membre['sexe'],
        'valide'        => (bool) $membre['valider'],
    ];
}

$messages = [
    'ajoute'     => ['ok', "L'athlète est ajouté."],
    'enregistre' => ['ok', 'Les modifications sont enregistrées.'],
    'supprime'   => ['ok', "L'athlète est supprimé."],
    'erreur'     => ['erreur', "L'athlète n'a pas pu être supprimé."],
];
$message = is_string($_GET['message'] ?? null) ? ($messages[$_GET['message']] ?? null) : null;
?>
<link rel="stylesheet" href="/css/membre.css?v=<?= filemtime(__DIR__ . '/../../css/membre.css') ?>">
<main class="page-membre">
    <?php if ($message): ?>
        <p class="message-membre <?= $message[0] ?>" role="status"><?= h($message[1]) ?></p>
    <?php endif; ?>

    <div class="titre-membre">
        <h1>Mes athlètes</h1>
        <button type="button" id="BoutonAjouter" class="bouton-principal"><i class="fa fa-plus"></i>Ajouter un athlète</button>
    </div>

    <?php if (!$athletes): ?>
        <p class="message-membre">Aucun athlète dans ce compte. Ajoutez-en un pour pouvoir l'inscrire à une course.</p>
    <?php endif; ?>

    <div class="liste-athletes">
        <?php foreach ($athletes as $numero => $athlete): ?>
            <?php $details = array_filter([$athlete['dateNaissance'], $athlete['ville'], $athlete['club']]); ?>
            <button type="button" class="carte-athlete<?= $athlete['sexe'] === 'D' ? ' femme' : '' ?>" data-athlete="<?= $numero ?>" aria-expanded="false">
                <span class="avatar"><i class="fa fa-user"></i></span>
                <span class="infos-athlete">
                    <strong><?= h($athlete['prenom'] . ' ' . $athlete['nom']) ?></strong>
                    <span><?= h(implode(' · ', $details)) ?></span>
                    <?php if (!$athlete['valide']): ?>
                        <span class="a-completer">À compléter pour pouvoir l'inscrire</span>
                    <?php endif; ?>
                </span>
                <i class="fa fa-pencil"></i>
            </button>
        <?php endforeach; ?>
    </div>

    <section id="FicheAthlete" class="fiche-athlete" hidden>
        <h2 id="TitreFiche"></h2>
        <form id="FormAthlete" method="post" action="/actions/action-member-add.php" novalidate>
            <input type="hidden" name="ID">
            <label>Prénom *<input type="text" name="prenom" maxlength="50" autocomplete="off"></label>
            <label>Nom *<input type="text" name="nom" maxlength="50" autocomplete="off"></label>
            <label>Année de naissance *<input type="text" name="dateNaissance" inputmode="numeric" maxlength="4" placeholder="1988"></label>
            <label>Genre *
                <select name="sexe">
                    <option value="">Sélectionner</option>
                    <option value="D">Dame</option>
                    <option value="H">Homme</option>
                </select>
            </label>
            <label class="large">Adresse e-mail *<input type="email" name="email"></label>
            <label class="large">Adresse<input type="text" name="adresse"></label>
            <label>NPA *<input type="text" name="zip"></label>
            <label>Localité *<input type="text" name="ville"></label>
            <label>Pays<input type="text" name="pays"></label>
            <label>Club<input type="text" name="club"></label>
            <p class="large champs-obligatoires">Les champs avec un * sont obligatoires.</p>
            <p id="ErreurFiche" class="large message-membre erreur" role="alert" hidden></p>
            <div class="large boutons-fiche">
                <button type="submit" class="bouton-principal"><i class="fa fa-check"></i>Enregistrer</button>
                <button type="button" id="BoutonAnnuler" class="bouton-secondaire">Annuler</button>
                <button type="submit" id="BoutonSupprimer" form="FormSupprimer" class="bouton-supprimer"><i class="fa fa-trash"></i>Supprimer</button>
            </div>
        </form>
        <form id="FormSupprimer" method="post" action="/actions/action-member-delete.php">
            <input type="hidden" name="ID">
        </form>
    </section>
</main>
<script>
    window.ATHLETES = <?= json_encode($athletes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
</script>
<script src="/js/membre.js?v=<?= filemtime(__DIR__ . '/../../js/membre.js') ?>"></script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
