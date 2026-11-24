<?php
    require_once __DIR__ . "/../../../includes/member-guard.php";	
	require_once __DIR__ . "/../../../includes/registerManager-header.php";	
    require_once __DIR__ . "/../../../includes/MysqlConnect.php";	
	require_once __DIR__ . "/../../../includes/dataRaceSelected.php";

function chargement()
{
    secondes=5;
   // setTimeout(redirect,secondes*1000);
  //  change_valeur();
  //  timer=setInterval(change_valeur, 1000);
 
}
 
function redirect()
{
    window.location='../../';
}
 
function change_valeur()
{
    if(secondes>1)
    {
        document.getElementById('compteur').innerHTML=secondes + ' secondes';
    }
     
    else if(secondes>=0)
    {
        document.getElementById('compteur').innerHTML=secondes + ' seconde';   
    }
     
    else
    {
        clearTimeout(timer);   
    }
    secondes--;
}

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

function Informations()
{
	f1 = document.getElementById("ValueCourse");
	f1.action="../../informations2023.php";
	f1.submit();
}
</script>
</head>
    <body onload="chargement();">
	<?php
	  include("Header.php");
 
	  ?>

<div id="corps">
		<h2> <i class="fa fa-check-circle" style="color:LightGreen; font-size:48px;" ></i> Maintenant vous pouvez aller à la caisse pour payer et récupérer votre dossard </h2>
        	 <!--- Couverture --->
<form method="get" action="formulaireInscriptionSurPlace.php" id="ValueCourse" name="ValueCourse" >
<!-- Tableau information de la course !-->

	<input type="hidden" name="idCoureur" id="idCoureur" />
	<input type="hidden" name="DateCourse" id="DateCourse"   value= '<?php echo $_GET['DateCourse'] ?>' />
	<input type="hidden" name="NomCourse" id="NomCourse"  value= '<?php echo $_GET["NomCourse"] ?>' />
	<input type="hidden" name="NumCat" id="NumCat" />
	<input type="hidden" name="NomCat" id="NomCat" />
	<input type="hidden" name="OnLine" id="OnLine" />
	<input type="hidden" name="Option" id="Option" />
	<input type="hidden" name="LastAdresseID" id="LastAdresseID"  value= '<?php echo  $_GET["LastAdresseID"] ?>' />
	<input type="hidden" name="Nbretape" id="Nbretape" value= '<?php echo  $_GET["NbrEtape"] ?>' />

	<Button class="ButtonResultat"  style="width: 30% ;Height : 80px ; font-size:24px; margin :20px; padding :20px;" onclick="AddNewInscriptionWithSameAdresse()">
	Nouvelle Inscription </br> avec la même adresse
		</Button>
		
	<Button class="ButtonResultat"  style="width: 30% ;Height : 80px ; font-size:24px; margin :20px; padding :20px;" onclick="AddNewInscriptionWithoutSameAdresse()">
	Nouvelle Inscription
		</Button>
		<Button class="ButtonResultat"  style="width: 30% ;Height : 80px ; font-size:24px; margin :20px; padding :20px;" onclick="Informations()">
		Informations événement
		</Button>

</form>
</div>
</body>
</html>