<?php
/* Menu de la zone membre */
if (!isset($_SESSION['user']['login'])) {
	exit('Aucun utilisateur connecté.');
}
$pageMembre = basename($_SERVER['SCRIPT_NAME']);
$dansMembre = str_contains($_SERVER['SCRIPT_NAME'], '/member/');
?>
<nav class="menu-course">
	<a href="/pages/member/index.php"<?= $dansMembre && $pageMembre === 'index.php' ? ' class="actif"' : '' ?>><i class="fa fa-users"></i>Mes athlètes</a>
	<a href="/pages/member/cart.php"<?= $dansMembre && $pageMembre === 'cart.php' ? ' class="actif"' : '' ?>><i class="fa fa-shopping-cart"></i>Mes inscriptions</a>
	<a href="/auth/logout.php"><i class="fa fa-sign-out"></i>Déconnexion</a>
</nav>
