<?php
    require_once __DIR__ . "/../../../includes/member-guard.php";	
	require_once __DIR__ . "/../../../includes/registerManager-header.php";	
    require_once __DIR__ . "/../../../includes/MysqlConnect.php";	
	require_once __DIR__ . "/../../../includes/dataRaceSelected.php";
?>
<script>

function AddNewInscriptionWithSameAdresse()
{
	f1 = document.getElementById("ValueCourse");
	f1.submit();
}

function AddNewInscriptionWithoutSameAdresse()
{
	TableCoureur = document.getElementById("LastAdresseID");
	TableCoureur.value = "0";
	f1 = document.getElementById("ValueCourse");
	f1.submit();
}
</script>
</head>
    <body>

<div id="corps">
		<h2> <i class="fa fa-check-circle" style="color:LightGreen; font-size:48px;" ></i> Maintenant vous pouvez aller à la caisse pour payer et récupérer votre dossard </h2>
        	 <!--- Couverture --->
<form method="get" action="formulaireInscriptionSurPlace.php" id="ValueCourse" name="ValueCourse" >
<!-- Tableau information de la course !-->
	<input type="hidden" name="LastAdresseID" id="LastAdresseID"  value= '<?php echo  $_GET["LastAdresseID"] ?>' />

	<Button class="ButtonResultat"  style="width: 30% ;Height : 80px ; font-size:24px; margin :20px; padding :20px;" onclick="AddNewInscriptionWithSameAdresse()">
	Nouvelle Inscription </br> avec la même adresse
		</Button>
		
	<Button class="ButtonResultat"  style="width: 30% ;Height : 80px ; font-size:24px; margin :20px; padding :20px;" onclick="AddNewInscriptionWithoutSameAdresse()">
	Nouvelle Inscription
		</Button>

</form>
</div>
</body>
</html>