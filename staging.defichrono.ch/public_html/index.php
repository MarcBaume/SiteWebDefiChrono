<?php
/* Page d'accueil : événements à l'affiche, puis anciens événements, avec une recherche (js/index.js) */
require_once __DIR__ . "/includes/Header.php";

/** Icône de chaque type de course ; un coureur pour les autres types */
const ICONES_SPORT = [
	'Bia'       => 'Defi_BiathlonV2.svg',
	'multi'     => 'Defi_MultiV2.svg',
	'Bike'      => 'Defi_VeloV2.svg',
	'Triathlon' => 'Defi_TriathlonV2.svg',
];

function h($texte): string
{
	return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

function iconeSport(array $course): string
{
	return '/images/' . (ICONES_SPORT[$course['Type']] ?? 'Defi_CoureurV2.svg');
}

/** Adresse de l'image de la course (couverture, sinon logo), ou null */
function imageCourse(array $course): ?string
{
	$dossier = $course['Nom_Course'] . substr((string) $course['Date'], 0, 4);
	foreach (['couvertureAccueil.jpg', 'logo.jpg'] as $image) {
		if (is_file(__DIR__ . "/courses/$dossier/info/images/$image")) {
			return '/courses/' . rawurlencode($dossier) . "/info/images/$image";
		}
	}
	return null;
}

/** Une carte ; toute la carte est cliquable grâce au lien du titre. $ancienne : petite carte sans la présentation. */
function afficherCarte(array $course, bool $ancienne): void
{
	$date  = formatMysqlDate($course['Date']);
	$image = imageCourse($course);
	// Texte dans lequel la recherche se fait
	$recherche = $course['Nom_Course'] . ' ' . $course['Lieu'] . ' ' . $date;
	?>
	<article class="carte-course<?= $ancienne ? ' ancienne' : '' ?>" data-recherche="<?= h($recherche) ?>">
		<h3>
			<img class="icone-sport" src="<?= iconeSport($course) ?>" alt="">
			<a href="/pages/informations.php?IdRace=<?= (int) $course['ID'] ?>"><?= h($course['Nom_Course']) ?></a>
		</h3>
		<div class="contenu-course">
			<?php if ($image !== null): ?>
				<img class="image-course" src="<?= h($image) ?>" alt=""<?= $ancienne ? ' loading="lazy"' : '' ?>>
			<?php else: ?>
				<span class="image-course sans-image"><img src="<?= iconeSport($course) ?>" alt=""></span>
			<?php endif; ?>
			<div class="texte-course">
				<div class="infos-course">
					<span><i class="fa fa-calendar"></i><?= h($date) ?></span>
					<span><i class="fa fa-map-marker"></i><?= h($course['Lieu']) ?></span>
				</div>
				<?php if (!$ancienne && trim((string) $course['PresentationAccueil']) !== ''): ?>
					<div class="presentation-course"><?= $course['PresentationAccueil'] /* HTML écrit par l'administrateur */ ?></div>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<?php
}

$aLAffiche = $pdo->query('SELECT * FROM Course WHERE DateEndIndex >= NOW() ORDER BY DateEndIndex ASC')->fetchAll(PDO::FETCH_ASSOC);
$passees   = $pdo->query('SELECT * FROM Course WHERE Date < NOW() ORDER BY Date DESC')->fetchAll(PDO::FETCH_ASSOC);
// Une course terminée mais encore à l'affiche n'est montrée qu'une fois
$dejaAffichees = array_column($aLAffiche, 'ID');
$anciennes     = []; // [année => courses], la plus récente en premier
foreach ($passees as $course) {
	if (!in_array($course['ID'], $dejaAffichees)) {
		$anciennes[substr((string) $course['Date'], 0, 4)][] = $course;
	}
}
?>
<link rel="stylesheet" href="/css/index.css?v=<?= filemtime(__DIR__ . '/css/index.css') ?>">
<main class="page-accueil">
	<div class="recherche-courses" role="search">
		<i class="fa fa-search"></i>
		<input type="search" id="RechercheCourse" placeholder="Chercher une course, un lieu, une date..." aria-label="Chercher une course" autocomplete="off">
	</div>
	<p id="AucuneCourse" class="aucune-course" role="status" hidden>Aucune course trouvée</p>

	<?php foreach ($aLAffiche as $course) { afficherCarte($course, false); } ?>

	<?php foreach ($anciennes as $annee => $courses): ?>
		<section class="annee-anciennes">
			<h2>Anciens événements <strong><?= h($annee) ?></strong></h2>
			<div class="courses-anciennes">
				<?php foreach ($courses as $course) { afficherCarte($course, true); } ?>
			</div>
		</section>
	<?php endforeach; ?>
</main>
<script src="/js/index.js?v=<?= filemtime(__DIR__ . '/js/index.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
