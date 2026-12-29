<?php
require_once __DIR__ . '/../includes/Header.php';

$lienEmail = 'mailto:info@defichrono.ch?subject=' . rawurlencode('Demande pour une course');
?>
<link rel="stylesheet" href="/css/contacts.css?v=<?= filemtime(__DIR__ . '/../css/contacts.css') ?>">
<main class="page-contacts">
	<section class="presentation">
		<div>
			<h1>À propos de Défi Chrono</h1>
			<p>Nous sommes une équipe de passionnés de sport et nous chronométrons des manifestations sportives depuis 2015.</p>
			<p>Chaque course est unique. C'est pourquoi nous utilisons notre propre logiciel, que nous adaptons aux besoins de chaque organisateur.</p>
			<a class="bouton-contact" href="<?= $lienEmail ?>"><i class="fa fa-envelope" aria-hidden="true"></i>Demander une offre à info@defichrono.ch</a>
		</div>
		<img src="/images/equipe.jpg" width="640" height="640" alt="L'équipe de Défi Chrono : quatre personnes en polo bleu">
	</section>

	<h2>Ce que nous proposons aux organisateurs</h2>
	<div class="grille-contacts">
		<div class="carte-contacts">
			<i class="fa fa-laptop" aria-hidden="true"></i>
			<div>
				<h3>Inscriptions en ligne</h3>
				<p>Les coureurs s'inscrivent et paient directement sur notre site.</p>
			</div>
		</div>
		<div class="carte-contacts">
			<i class="fa fa-pencil-square-o" aria-hidden="true"></i>
			<div>
				<h3>Inscriptions sur place</h3>
				<p>Les inscriptions tardives sont saisies rapidement, sur plusieurs ordinateurs à la fois.</p>
			</div>
		</div>
		<div class="carte-contacts">
			<i class="fa fa-clock-o" aria-hidden="true"></i>
			<div>
				<h3>Chronométrage</h3>
				<p>Les temps passent directement du système de chronométrage à notre logiciel.</p>
			</div>
		</div>
		<div class="carte-contacts">
			<i class="fa fa-trophy" aria-hidden="true"></i>
			<div>
				<h3>Classements sur mesure</h3>
				<p>Les classements sont établis selon vos souhaits et publiés sur notre site.</p>
			</div>
		</div>
	</div>

	<h2>Notre histoire</h2>
	<div class="etape-histoire">
		<strong>2015</strong>
		<p>Lors d'un camp d'entraînement, deux amis décident de s'engager davantage pour leurs sociétés sportives et de reprendre le chronométrage d'une manifestation. Avec l'aide de Jura Défi, ils se lancent aux courses du Trophée du Doubs.</p>
	</div>
	<div class="etape-histoire">
		<strong>2019</strong>
		<p>Des amis rejoignent l'aventure pour répondre à une demande toujours plus grande, et du nouveau matériel rend le chronométrage plus fiable. Jura Défi Chrono devient Défi Chrono.</p>
	</div>
	<div class="etape-histoire">
		<strong>Aujourd'hui</strong>
		<p>Notre site réunit les inscriptions, le paiement en ligne, les listes de départ et les résultats. Chaque coureur peut gérer ses inscriptions depuis son compte.</p>
	</div>

	<h2>Notre équipe</h2>
	<div class="grille-contacts">
		<div class="carte-contacts">
			<div>
				<h3>Marc Baume</h3>
				<p>Chronométrage et développement informatique</p>
			</div>
		</div>
		<div class="carte-contacts">
			<div>
				<h3>Maël Schafroth</h3>
				<p>Chronométrage et marketing</p>
			</div>
		</div>
		<div class="carte-contacts">
			<div>
				<h3>Antoine Baume</h3>
				<p>Chronométrage</p>
			</div>
		</div>
		<div class="carte-contacts">
			<div>
				<h3>Christian Willemin</h3>
				<p>Chronométrage</p>
			</div>
		</div>
	</div>

	<section class="bloc-contact">
		<div>
			<h2>Nous contacter</h2>
			<p>Vous organisez une course ou vous avez une question ? Écrivez-nous.</p>
			<a class="bouton-contact" href="<?= $lienEmail ?>"><i class="fa fa-envelope" aria-hidden="true"></i>info@defichrono.ch</a>
		</div>
		<address>
			<strong>Défichrono Baume</strong><br>
			Rue des Alisiers 37<br>
			2340 Le Noirmont
		</address>
	</section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
