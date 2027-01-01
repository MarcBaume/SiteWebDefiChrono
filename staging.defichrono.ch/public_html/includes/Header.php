<?php 
$today = date("Y-m-d H:i:s"); 
date_default_timezone_set('Europe/Paris');
if (session_status() !== PHP_SESSION_ACTIVE) {

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}
// --- La setlocale() fonctionnne pour strftime mais pas pour DateTime->format()
setlocale(LC_TIME, 'fr_FR.utf8','fra');// OK 
 /*************************** CONNECTION AVEC LA BASE DE DONNEES ***********************************/
require_once __DIR__ . "/MysqlConnect.php";
require_once   "functions.php";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta property="og:description" content="chronométrage, chrono, jura, franches-montagnes, Jura défi, course à pied, Sport, Jura défi chrono" />  
	<title>Défi Chrono</title>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Rubik">
	<meta name="viewport" content="width=750">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

	<link rel="stylesheet" title="defaut" href="" type="text/css"/>
	<meta http-equiv="cache-control" content="no-cache"> <!-- tells browser not to cache -->
	<meta http-equiv="expires" content="0"> <!-- says that the cache expires 'now' -->
	<meta http-equiv="pragma" content="no-cache"> <!-- says not to use cached stuff, if there is any -->

<!--	<link rel="stylesheet" type="text/css" media="screen and (max-width: 480px)" href="style-mobilV2.css" /> -->
	<script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.1/jquery.min.js"></script>
	<script src="../js/prototype.js" ></script>
	<script src="../js/FonctionDefiChrono3.js?v=1"></script>
	<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
	<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/d3/4.2.2/d3.min.js" charset="utf-8"></script>
  	<?php $css = '/css/style.css'; ?>
	<link rel="stylesheet" href="<?= $css ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . $css) ?>">
	<link rel="stylesheet" href="/css/menu.css?v=<?= filemtime(__DIR__ . '/../css/menu.css') ?>">
<?php
$pageEntete   = basename($_SERVER['SCRIPT_NAME']);
$estConnecte  = isset($_SESSION['user']['login']);
$nomConnecte  = $estConnecte ? explode('@', $_SESSION['user']['login'])[0] : '';
$lienMembre   = $estConnecte
	? '/pages/member/index.php'
	: 'https://defichrono.ch/auth/oidc-login.php?destination=/pages/membres/index.php';
?>
<?php if (empty($modeIntegre)): // la page intégrée dans un autre site n'a ni en-tête ni menu ?>
<header class="entete-site">
	<a class="logo-site" href="/index.php"><img src="/images/LogoDefiChrono.svg" alt="Défi Chrono, accueil"></a>
	<nav class="boutons-site">
		<a class="bouton-site<?= $pageEntete === 'index.php' ? ' actif' : '' ?>" href="/index.php" title="Accueil" aria-label="Accueil"><i class="fa fa-home"></i></a>
		<a class="bouton-site<?= $pageEntete === 'oidc-login.php' ? ' actif' : '' ?>" href="<?= $lienMembre ?>" title="Mon compte" aria-label="Mon compte"><i class="fa fa-user-circle"></i><?= htmlspecialchars($nomConnecte) ?></a>
		<a class="bouton-site<?= $pageEntete === 'contacts.php' ? ' actif' : '' ?>" href="/pages/contacts.php" title="À propos" aria-label="À propos"><i class="fa fa-info-circle"></i></a>
	</nav>
</header>
<?php endif; ?>
