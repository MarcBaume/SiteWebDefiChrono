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
	
	<meta name="viewport" content="width=device-width, maximum-scale=1.0, user-scalable=yes">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.4.0/css/font-awesome.min.css">
	<link rel="stylesheet" title="defaut" href="../../../css/style.css" type="text/css"/>
	<meta http-equiv="cache-control" content="no-cache"> <!-- tells browser not to cache -->
	<meta http-equiv="expires" content="0"> <!-- says that the cache expires 'now' -->
	<meta http-equiv="pragma" content="no-cache"> <!-- says not to use cached stuff, if there is any -->

<!--	<link rel="stylesheet" type="text/css" media="screen and (max-width: 480px)" href="style-mobilV2.css" /> -->
	<script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.1/jquery.min.js"></script>
	<script src="../../../js/prototype.js" ></script>
	<script src="../../../js/FonctionDefiChrono3.js?v=1"></script>
	<script src="https://unpkg.com/leaflet@1.0.3/dist/leaflet.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/d3/4.2.2/d3.min.js" charset="utf-8"></script>
	<script type="text/javascript" src="https://media.payrexx.com/modal/v1/modal.min.js"></script>
<script>
	function getURLHeader( ValueFind, IDElement) 
	{
		if (window.location.href.search(ValueFind)>-1)
		{
			document.getElementById(IDElement).classList.add("dotDisplayedHeader");
			document.getElementById(IDElement).classList.remove("dotHeader");
		}
		else
		{
			document.getElementById(IDElement).classList.add("dotHeader");
			document.getElementById(IDElement).classList.remove("dotDisplayedHeader");
		}
	}
	function getURLHeader4( ValueFind,  ValueFind2,ValueFind3,ValueFind4,IDElement) 
	{
		if (window.location.href.search(ValueFind)>-1 || window.location.href.search(ValueFind2)>-1|| window.location.href.search(ValueFind3)>-1|| window.location.href.search(ValueFind4)>-1)
		{
			document.getElementById(IDElement).classList.add("dotDisplayedHeader");
			document.getElementById(IDElement).classList.remove("dotHeader");

		}
		else
		{
			document.getElementById(IDElement).classList.add("dotHeader");
			document.getElementById(IDElement).classList.remove("dotDisplayedHeader");
		}
	}
</script>
