<?php
    require_once __DIR__ . "/../../includes/member-guard.php";	
	require_once __DIR__ . "/../../includes/member-header.php";	
    require_once __DIR__ . "/../../includes/MysqlConnect.php";	
	require_once __DIR__ . "/../../includes/dataRaceSelected.php";
    require_once __DIR__ . "/../../includes/member-menu.php";

	$TotalInscriptionPhp = 0;	
?>
<script>
function checkForm(action, idRace) 
{
	var f = document.getElementById("FormRace");
	var t = document.getElementById("IdRace");
	console.log(t);
	t.value= idRace;
	f.action = action;
	f.submit();
}

</script>
	<h3>

	<?php
	if ($_SESSION["user"]['niveau'] == 2 || $_SESSION["user"]['niveau'] ==0)
	{
		echo 'Course de '. $_SESSION["user"]['login'] . ' / '. $_SESSION["user"]['NomEntreprise']."/". $_SESSION["user"]['niveau'];
	}
	else if ($_SESSION["user"]['niveau'] > 3)
	{
		echo 'Administrateur du site';
	}
	else
	{
		header('Location: membres.php'); 
		exit;
		
	}?>
	</h3>
	<?php if ((string) ($_SESSION["user"]["niveau"] ?? "") === "4"): ?>
		<p><a href="/pages/admin/import-resultats.php">Importer les résultats dans la base de données</a></p>
	<?php endif; ?>
	<table border="0">
	<th width="10%"> Date</th>
	<th width="30%"> Evénements</th>
	<th width="30%"> Lieu</th>
	<th width="30%"> Actions</th>
	<?php
		if ($_SESSION["user"]['NomEntreprise'] == "")
		{
			$sql = 'SELECT * FROM Course ORDER BY Date DESC';
			$stmt = $pdo->prepare($sql);
			$stmt->execute();
		}
		else
		{
			$sql = 'SELECT * FROM Course WHERE KeyNomCourse = :KeyNomCourse ORDER BY Date ASC';
			$stmt = $pdo->prepare($sql);
			$stmt->execute(array(
				':KeyNomCourse' => $_SESSION["user"]['NomEntreprise']
			));
		}

		// Récupération des résultats
		if ($stmt)
		{
		$Background = 0;

		while ($val = $stmt->fetch(PDO::FETCH_ASSOC))
		{
			if ($Background == 1)
			{
				$Background = 0;?>
				<tr style="background: #ededed;">
				<?php
			}
			else
			{
				$Background = 1;?>
				<tr style="background: #ffffff;">
				<?php
			}	
	  		?>
			<td><?php  echo  $val ["Date"]?></td>
			<td><?php echo  $val ["Nom_Course"];?> </td>
			<td><?php echo  $val ["Lieu"].  $val ["ID"];?> </td>
				<?php $date = date_parse($val ["Date"]);
				$annee = $date['year'];?>
			<td>
				
				<button type ="button" style="float:right;margin-right :10px;" 
				onClick="checkForm('../registerOnSite/formulaireInscriptionSurPlace.php','<?php echo $val["ID"] ?>')" 
				title="inscription" data-toggle="tooltip" data-placement="top">
					<span class="dot">
							<i class="fa fa-wpforms"  style= "font-size: 24px;margin:8px;margin-left:10px;color: #4095f5;"></i>
					</span>
				</button>

				<button type ="button" style="float:right;margin-right :10px;" 
				onClick="checkForm('inscriptions/listeInscriptionOrganisateur.php','<?php echo $val["ID"] ?>')" 
				title="Gestion Liste départ" data-toggle="tooltip" data-placement="top">
					<span class="dot">
						<i class="fa fa-list" style= "font-size: 22px;margin:9px;color: #4095f5;"></i>
					</span>
				</button>
				<button type ="button" style="float:right;margin-right :10px;" 
				onClick="checkForm('form-Discount-Code.php','<?php echo $val["ID"] ?>')" title="Codes de réduction" 
				data-toggle="tooltip" data-placement="top">
					<span class="dot">
							<i class="fa fa-gift"  style= "font-size: 24px;margin:8px;margin-left:10px;color: #4095f5;"></i>
					</span>
				</button>
		
			</td>
			</tr>
<?php
		}
	}
	else
	{
		echo 'Pas de course';
	}
	?>
	 </table>


