<?php 
$today = date("Y-m-d H:i:s"); 
date_default_timezone_set('Europe/Paris');

// --- La setlocale() fonctionnne pour strftime mais pas pour DateTime->format()
setlocale(LC_TIME, 'fr_FR.utf8','fra');// OK 
 /*************************** CONNECTION AVEC LA BASE DE DONNEES ***********************************/
require_once __DIR__ . "/MysqlConnect.php";

?>

<!DOCTYPE html>
<html>
<head>
<title>Zone membres Défi Chrono</title>
	<meta charset="utf-8">
	<meta name="robots" content="noindex, nofollow">
			<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Rubik">

	<meta name="viewport" content="width=750">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.4.0/css/font-awesome.min.css">
<?php
$css = '/css/style.css';
$fichier = $_SERVER['DOCUMENT_ROOT'] . $css;
$version = is_file($fichier) ? filemtime($fichier) : 1;
?>
<link rel="stylesheet" href="<?= $css ?>?v=<?= $version ?>">
	<meta http-equiv="cache-control" content="no-cache"> <!-- tells browser not to cache -->
	<meta http-equiv="ex-pires" content="0"> <!-- says that the cache expires 'now' -->
	<meta http-equiv="pragma" content="no-cache"> <!-- says not to use cached stuff, if there is any -->

<!--	<link rel="stylesheet" type="text/css" media="screen and (max-width: 480px)" href="style-mobilV2.css" /> -->
	<script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.1/jquery.min.js"></script>
	<script src="../../js/prototype.js" ></script>
	<script src="../../js/FonctionDefiChrono3.js?v=1"></script>
	<script src="https://unpkg.com/leaflet@1.0.3/dist/leaflet.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/d3/4.2.2/d3.min.js" charset="utf-8"></script>
	<script type="text/javascript" src="https://media.payrexx.com/modal/v1/modal.min.js"></script>
<link rel="stylesheet" href="/css/menu.css?v=<?= filemtime(__DIR__ . '/../css/menu.css') ?>">
<?php
$membreConnecte = $_SESSION['user']['login'] ?? '';
?>
<header class="entete-site">
	<a class="logo-site" href="/index.php"><img src="/images/LogoDefiChrono.svg" alt="Défi Chrono, accueil"></a>
	<nav class="boutons-site">
		<a class="bouton-site" href="/index.php" title="Accueil" aria-label="Accueil"><i class="fa fa-home"></i></a>
		<a class="bouton-site<?= str_contains($_SERVER['SCRIPT_NAME'], '/member/') ? ' actif' : '' ?>" href="/pages/member/index.php" title="Mon compte" aria-label="Mon compte"><i class="fa fa-user-circle"></i><?= htmlspecialchars(explode('@', $membreConnecte)[0]) ?></a>
		<a class="bouton-site" href="/pages/contacts.php" title="À propos" aria-label="À propos"><i class="fa fa-info-circle"></i></a>
		<?php if ($membreConnecte !== '' && in_array((int) $_SESSION['user']['niveau'], [2, 4], true)): ?>
			<a class="bouton-site<?= str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? ' actif' : '' ?>" href="/pages/admin/index.php" title="Administration" aria-label="Administration"><i class="fa fa-lock"></i></a>
		<?php endif; ?>
	</nav>
</header>
