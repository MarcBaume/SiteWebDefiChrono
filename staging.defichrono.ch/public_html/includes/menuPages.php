<?php
/* Bandeau de la course et menu. Variables fournies par dataRaceSelected.php. */
if (!empty($ANNEE_COURSE)) {
    $nomDossierCourse = $NOM_COURSE . $ANNEE_COURSE;
    $avecLogo = is_file(__DIR__ . "/../courses/$nomDossierCourse/info/images/logo.jpg");

    // Boutons : page => [icône, libellé]
    $ongletsCourse = ['informations.php' => ['fa-info', 'Informations']];
    if (!$course['xNoListeDepart']) {
        $ongletsCourse['listes.php'] = ['fa-list', 'Liste de départ'];
    }
    if ($today < $course['DATE_END_INSCRIPTION'] && !$course['InscriptionExtern']) {
        $ongletsCourse['formulaire.php'] = ['fa-wpforms', 'Inscription'];
    }
    if ($today > $course['Date']) {
        $ongletsCourse['resultats.php'] = ['fa-trophy', 'Résultats'];
    }

    $siteCourse = trim((string) $Site);
    if ($siteCourse !== '' && !preg_match('~^https?://~i', $siteCourse)) {
        $siteCourse = 'http://www.' . $siteCourse;
    }
    $pageActuelle = basename($_SERVER['SCRIPT_NAME']);
    ?>
    <div class="bandeau-course">
        <?php if ($avecLogo): ?>
            <img class="logo-course" src="../courses/<?= rawurlencode($nomDossierCourse) ?>/info/images/logo.jpg" alt="">
        <?php endif; ?>
        <div class="nom-course"><?= htmlspecialchars("$NOM_COURSE $ANNEE_COURSE") ?></div>
        <button type="button" class="bouton-editions" onclick="VisiblePopUPHisto()"><i class="fa fa-trophy"></i> Anciennes éditions</button>
    </div>

    <nav class="menu-course">
        <?php if ($siteCourse !== ''): ?>
            <a href="<?= htmlspecialchars($siteCourse) ?>" target="_blank" rel="noopener"><i class="fa fa-globe"></i> Site</a>
        <?php endif; ?>
        <?php foreach ($ongletsCourse as $page => [$icone, $libelle]): ?>
            <a href="<?= $page ?>?IdRace=<?= (int) $IdRace ?>"<?= $page === $pageActuelle ? ' class="actif" aria-current="page"' : '' ?>><i class="fa <?= $icone ?>"></i> <?= $libelle ?></a>
        <?php endforeach; ?>
    </nav>
    <?php
}
?>
<script>
function VisiblePopUPHisto() {
	const popup = document.getElementById("popUPResult");
	if (popup) {
		popup.style.display = popup.style.display === "block" ? "none" : "block";
	}
}
</script>
