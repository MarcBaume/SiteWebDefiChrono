<?php
    require_once __DIR__ . "/../../includes/member-guard.php";	
	require_once __DIR__ . "/../../includes/member-header.php";	
    require_once __DIR__ . "/../../includes/MysqlConnect.php";	
	require_once __DIR__ . "/../../includes/dataRaceSelected.php";
    require_once __DIR__ . "/../../includes/member-menu.php";

	$TotalInscriptionPhp = 0;	
?>
</br>
<div id="corps">

<?php 
// Selon l'état du paiement
if ($_GET["StatusPaiement"] == "waiting" || $_GET["StatusPaiement"] == "reserved" )
{
	?>
	<h3> Votre demande de  paiement d'inscriptions : <?php echo $_GET["Login"] ?>  à été pris en compte</h3>
	</br> 
    <p> Lorsque nous aurions validé votre paiement celui-ci va être mis à jour </p>
<?php
}
else
{ 
	?>
	<h3> Mal Heureusement votre paiement a été refusé : <?php echo $_GET["Login"] ?> </h3>

	</br> 
<?php
}?>

</body>
</html>
