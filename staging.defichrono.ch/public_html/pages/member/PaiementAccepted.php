<?php
    require_once __DIR__ . "/../../includes/member-guard.php";	
	require_once __DIR__ . "/../../includes/member-header.php";	
    require_once __DIR__ . "/../../includes/MysqlConnect.php";	
	require_once __DIR__ . "/../../includes/dataRaceSelected.php";
    require_once __DIR__ . "/../../includes/member-menu.php";

	$TotalInscriptionPhp = 0;	
?>
<div id="corps">
<img src="../../images/FilRougeInscription6.png" style="width: 100%" >
	<h3> Merci votre paiement est accepté  : <?php echo $_GET["Login"] ?> </h3>
	</br> 
	<?php
 	$Value = 'True';
	$sql = 'SELECT * FROM inscription  WHERE OrderPayement=\''.$_GET["ID"].'\'';
	$c=0;
	$PrixTotal = 0;
	$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
	// On affiche chaque entrée une à une
	if (count($result) > 0) {

   
    // output data of each row
	?>
		<table> 
			<tr>
				<th width="20%"> Course</th>
				<th width="15%"> Nom</th>
				<th width="15%"> Prénom</th>
				<th width="15%"> Parcours </th>
				<th width="15%">  Catégorie</th>
				<th width="15%">  Etape</th>
				<th width="15%">  Prix</th>
			</tr>
			
		<?php
/* Utilisation d'un webhook
		$sql = 'UPDATE inscription SET Payer = \'Payé\'  WHERE OrderPayement=\''.$_GET["ID"].'\''; 
				if (!mysqli_query($con,$sql))
				{
					echo "Error update : Membres Nom" . mysql_error();
				}  */
		 foreach ($result as $row) {
						// Modifier les Informations en ajoutant Le Order ID dans la Colonne de la table inscription OrderPayement
				
				
		$PrixTotal = $PrixTotal + $donnees['Prix'];
			?>

			<tr>
				<td> <?php echo $donnees['course']; ?></td>
				<td> <?php echo $donnees['Nom']; ?></td>
				<td> <?php echo $donnees['Prenom']; ?></td>
				<td><?php echo $donnees['parcours']; ?></td>
				<td><?php echo $donnees['NomCategorie']; ?></td>
				<td><?php echo $donnees['NbrEtape']; ?></td>
				<td><?php echo $donnees['Prix']; ?></td>
			</tr>
			
			<?php
		}
		?>
</table>
<?
	}
?>


</body>
</html>
