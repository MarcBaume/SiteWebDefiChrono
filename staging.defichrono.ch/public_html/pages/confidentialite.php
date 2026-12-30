<?php
require_once __DIR__ . '/../includes/Header.php';
?>
<link rel="stylesheet" href="/css/confidentialite.css?v=<?= filemtime(__DIR__ . '/../css/confidentialite.css') ?>">
<main class="page-confidentialite">
	<h1>Protection des données</h1>
	<p>Cette page explique quelles données Défi Chrono utilise, pourquoi, et comment nous demander de les corriger ou de les supprimer.</p>

	<section>
		<h2>Qui est responsable ?</h2>
		<p>Le responsable des données traitées sur ce site est la raison individuelle :</p>
		<p><strong>Défichrono Baume</strong><br>Rue des Alisiers 37<br>2340 Le Noirmont<br>Suisse</p>
		<p>Pour toute question ou demande : <a href="mailto:info@defichrono.ch">info@defichrono.ch</a>.</p>
		<p>L'organisateur de chaque course est aussi responsable de l'usage qu'il fait des données des participants à sa course.</p>
	</section>

	<section>
		<h2>Quelles données utilisons-nous ?</h2>
		<dl>
			<dt>Votre compte</dt>
			<dd>Votre adresse e-mail et les athlètes que vous y ajoutez.</dd>
			<dt>Votre inscription</dt>
			<dd>Nom, prénom, date de naissance, sexe, adresse, pays, e-mail, club, équipe, parcours et catégorie. Selon la course, aussi votre numéro de téléphone, un contact d'urgence, une taille de t-shirt ou une remarque.</dd>
			<dt>Votre paiement</dt>
			<dd>Le montant, la référence et l'état du paiement. Les données de votre carte sont saisies chez Payrexx : nous ne les recevons pas.</dd>
			<dt>Votre course</dt>
			<dd>Numéro de dossard, temps de passage et classement.</dd>
		</dl>
	</section>

	<section>
		<h2>Pourquoi les utilisons-nous ?</h2>
		<p>Pour gérer votre compte, votre inscription et votre paiement, vous envoyer les e-mails liés à votre inscription, chronométrer la course et établir les classements. Elles permettent aussi de retrouver vos coordonnées lors d'une prochaine inscription sur place.</p>
		<p>Nous ne vendons pas vos données et le site n'affiche pas de publicité.</p>
	</section>

	<section>
		<h2>Qu'est-ce qui est visible sur le site ?</h2>
		<p>Les listes de départ et les résultats sont publics. Ils peuvent montrer le nom, le prénom, l'année de naissance, le sexe, la localité, le club, l'équipe, la catégorie, le numéro de dossard, les temps et le classement.</p>
		<p>Les membres connectés peuvent aussi voir un classement des athlètes sur les 12 derniers mois, avec le nom, les points, le nombre de podiums et le détail des courses (rang et temps). Le nom et les courses des moins de 18 ans n'y sont pas affichés.</p>
		<p>Votre adresse, votre e-mail, votre téléphone et votre contact d'urgence n'y sont pas affichés.</p>
	</section>

	<section>
		<h2>Qui reçoit vos données ?</h2>
		<dl>
			<dt>L'organisateur de la course</dt>
			<dd>Il reçoit les données d'inscription nécessaires à sa course. Il peut se trouver en Suisse ou dans un pays voisin, selon la course.</dd>
			<dt>Infomaniak (Suisse)</dt>
			<dd>Hébergement du site.</dd>
			<dt>Payrexx (Suisse)</dt>
			<dd>Paiement en ligne. Payrexx reçoit votre prénom, votre e-mail, le montant et la référence du paiement.</dd>
			<dt>Google, Cloudflare et unpkg (notamment États-Unis)</dt>
			<dd>Polices, icônes et outils d'affichage du site. Votre navigateur les charge directement chez eux : ils reçoivent donc votre adresse IP.</dd>
			<dt>Swisstopo (Suisse)</dt>
			<dd>Fonds de carte des parcours. Swisstopo reçoit votre adresse IP quand une carte s'affiche.</dd>
			<dt>YouTube, service de Google (notamment États-Unis)</dt>
			<dd>Vidéo de présentation de certaines courses. YouTube reçoit votre adresse IP et peut déposer ses propres cookies.</dd>
		</dl>
	</section>

	<section>
		<h2>Et les cookies ?</h2>
		<p>Notre site utilise un cookie de session. Il est nécessaire pour rester connecté et disparaît quand vous fermez votre navigateur. Le service de connexion et Payrexx peuvent aussi utiliser les cookies nécessaires à leur fonctionnement.</p>
		<p>Nous n'utilisons ni cookies publicitaires, ni outil de statistiques. Seules les vidéos YouTube peuvent déposer d'autres cookies.</p>
		<p>Vous pouvez refuser ou effacer les cookies dans les réglages de votre navigateur. Sans le cookie de session, la connexion à votre compte ne fonctionne pas.</p>
	</section>

	<section>
		<h2>Combien de temps les gardons-nous ?</h2>
		<p>Nous gardons les données de votre compte tant qu'il existe, et celles de vos inscriptions aussi longtemps que nécessaire pour la course, les paiements et nos obligations légales. Les résultats restent publiés comme archives sportives.</p>
	</section>

	<section>
		<h2>Quels sont vos droits ?</h2>
		<p>Vous pouvez demander quelles données nous avons sur vous, en recevoir une copie, les faire corriger ou supprimer, ou vous opposer à leur publication. Écrivez à <a href="mailto:info@defichrono.ch">info@defichrono.ch</a>. Nous pouvons vous demander de confirmer votre identité. Certaines données doivent être gardées lorsque la loi l'exige.</p>
		<p>Vous pouvez aussi modifier ou supprimer vos athlètes vous-même dans « Mon compte ».</p>
		<p>En cas de désaccord, vous pouvez vous adresser au Préposé fédéral à la protection des données et à la transparence (PFPDT) ou, dans l'Union européenne, à l'autorité de votre pays.</p>
	</section>

	<p class="mise-a-jour">Dernière mise à jour : 29 décembre 2026</p>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
