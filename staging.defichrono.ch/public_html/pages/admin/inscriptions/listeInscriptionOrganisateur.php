<?php
    require_once __DIR__ . "/../../../includes/member-guard.php";	
	require_once __DIR__ . "/../../../includes/registerManager-header.php";	
    require_once __DIR__ . "/../../../includes/MysqlConnect.php";	
	require_once __DIR__ . "/../../../includes/dataRaceSelected.php";
	require_once __DIR__ . "/../../../includes/registerManager-menu.php";
	$TotalInscriptionPhp = 0;	
	$ArrayParcours = array();?>
<script>
	var ArrayParcours = [];

</script>
	<?php
// <!---*************************************************
//                 Liste des parcours de la course
// *********************************************************!---->

// Afficher la liste des Parcours  Dossier dans la course ;
$pathfolderBaseRace = '../../../courses/'.$NOM_COURSE.$ANNEE_COURSE;
// CrÃ©ation de la liste de toutes les Dossier = Parcours 
$files1 = scandir($pathfolderBaseRace);
// Liste des ficbiers 
foreach ($files1  as $key => $Parcours) 
{ 

    if(is_dir($pathfolderBaseRace .'/'.$Parcours))
    {
        // Affichage dans la liste des dÃ©part dans le menu 
        if (strlen($Parcours) >2 && $Parcours != "info") 
        {	
            $pathfolderParcours = $pathfolderBaseRace .'/'.$Parcours;
          
        ?>	
        <script>
        /*********************** CREATION OBJET PARCOURS ******************************/
            var Parcours= new Object();
            Parcours.nom=<?php echo json_encode($Parcours); ?>;
            Parcours.NombreCoureurInscrit = 0;
            Parcours.info =  readJSON(<?php echo json_encode($pathfolderParcours); ?>+"/info.json");
            var ArrayDepart = [];
        </script>
        <?php
            //<!--- Liste des DÃ©part !---->
            // Afficher la liste des Parcours  Dossier dans la course ;
            $pathfolderParcours = $pathfolderBaseRace .'/'.$Parcours;
            // CrÃ©ation de la liste de toutes les Dossier = Depart 
            $filesDepart = scandir($pathfolderParcours);

            foreach ($filesDepart  as $key => $depart) 
            { 
				$pathfolderDepart =   $pathfolderParcours.'/'.$depart;
                if(is_dir($pathfolderDepart ))
                {
                    if (strlen($depart) >2)
                    {
                      
                    ?>
                        <script>
                        	var ArrayEtape = [];
                            var Depart= new Object();
                            Depart.Nom = <?php echo json_encode($depart); ?>;
                        </script>
                        <?php
                        // Lecture du fichier info.txt du depart 	
                        $pathFileInfo = $pathfolderDepart.'/info.json';
                        if (file_exists($pathFileInfo))
                        {
                            ?>
                            <script>

                        	Depart.info =  readJSON(<?php echo json_encode($pathFileInfo); ?>);
                          	 console.log( <?php echo json_encode($pathFileInfo);?>);
                           </script>
                            <?
                        }
                    	/***************** Etape ********************/
						$CmptEtape = 1;
						$filesEtape = scandir($pathfolderDepart);
						foreach ($filesEtape  as $key => $Etape) 
						{
							$pathFolderEtape = $pathfolderDepart .'/'. $Etape ;
					
							if (strlen($Etape) >2 && is_dir($pathFolderEtape)&& $Etape  != "info" )
							{
									
								// Lecture du fichier info.txt de l'étape 	
								$pathFileInfoEtape = $pathFolderEtape.'/info.json';
								if (file_exists($pathFileInfoEtape))
								{
									?> <script>
								
								</script>
								<?
									$pathfileImageEtape = $pathFolderEtape.'/images/Etape.jpg';
									if (file_exists ( $pathfileImageEtape ) == false)
									{
										$pathfileImageEtape = "";
									}
									$pathfileGpxEtape = $pathFolderEtape.'/images/Etape.xml';
									if (file_exists ( $pathfileGpxEtape ) == false)
									{
										$pathfileGpxEtape = "";
									}
									$CmptEtape ++;
									?> <script>
									var Etape = new Object();
									Etape.info = readJSON(<?php echo json_encode($pathFileInfoEtape); ?>);
									</script>
									<?							
								}
								?>
								<script>
								ArrayEtape.push(Etape);
								</script><?php
							}
						}	
                        ?>
                <script>
                	Depart.ArrayEtape = ArrayEtape;
                    ArrayDepart.push(Depart);
                    console.log(Depart); 
                </script><?php
                    }
                }	
            }
              
                ?>
              

            <script>
                Parcours.ArrayDepart =ArrayDepart;
                ArrayParcours.push(Parcours);
                
            </script><?php
        }
    }
}

?>
    <body>

    <script>
	var CoureurFind = new Object();
</script>

<div id="corps">
<table>
	<tr>
		
	
	</tr>
</table>
<Fieldset>
</div>
<center>
	<div id="formulaire">

		<p id="lblInformation" 
		style="visibility:hidden; display:none;padding:5px; border-style: solid; border-color: black; font-size:160%;background:#fa8a8a "></p>	

<form method="get"  id="FormulaireCoureur" name="FormulaireCoureur" style="display : none;" >
	<input type="hidden" name="NomCourse" id="NomCourse"  value= "<?php echo $NOM_COURSE.$ANNEE_COURSE?>" />
	<input type="hidden" name="NumCat" id="NumCat" />
	<input type="hidden" name="NomCat" id="NomCat" />
	<input type="hidden" name="OnLine" id="OnLine" />
	<input type="hidden" name="Option" id="Option" />
	<input type="hidden" name="IDCoureur" id="IDCoureur" />
	<input type="hidden"  id="NomParcours" name="NomParcours" />
	<input type="hidden"  id="NomDepart" name="NomDepart" />
	<input type="hidden"  id="TypelocalStorage" name="TypelocalStorage"  value= '<?php echo $course["TypeAttributionDossardAuto"] ?>'/>


	<!-- Tableau information dNomCourseu coureurs à inscrire !-->
	<div id="InformationsCoureurs">

		<table width="100%">
			<tr style="background:#C0C0C0;padding:20px;">
				<td style="padding: 10px;padding-left: 20px;">Dossard :</td>
				
				<td id="td_num_dossard" style="padding:5px; Background:lightblue;">
					<div style="display:flex;">
						<input type="text" name="num_dossard" id="num_dossard" />
						<input type="button" id="ButtonSendFormulaire"   class="ButtonResultat"  value="V" onclick="check()" style= "height: 40px";>  </br>
					</div>
				</td>
				<td style="padding: 10px;padding-left: 20px;">Nom & prénom :</td><td id="td_nom" style="padding:5px; Background:lightblue;"><input type="text" name="nom" id="nom" /> <input type="text" name="prenom" id="prenom" /></td>
			</tr>
			<tr style="height: 10px;"> 
				<td></td><td></td>
			</tr>
			<tr style="background:#C0C0C0;">
				<td style="padding: 10px;padding-left: 20px;">Année de Naissance :</td><td id="td_date"  style="padding:5px; Background:lightblue;">	<input  style="width: 70px;" onchange ="liste_depart(this.form,true);" type="text"  name="date" id="date"  /><i>Exemple : 1988</i>
				<td style="padding: 10px;padding-left: 20px;">Genre :</td>
				<td id="td_sexe" style="padding:5px; Background:lightblue;">
					<input type="hidden" name="sexe" id="sexe"  />
					<button  id= "SexeHomme" type="button" style=" font-size :24px" onclick="SelectSexe(true)" >
						<i class='fa fa-male' ></i>
					</button>
					<button  id= "SexeDame" type="button" style="color : #DB02EB; font-size :24px" onclick="SelectSexe(false)" >
						<i class='fa fa-female' ></i>	
					</button>
					<input type="hidden" name="adresse" id="adresse"  />
					<input type="hidden" name="zip" id="zip" /> 
					<input type="hidden" name="ville" id="ville"/>
					<input type="hidden" name="pays" id="pays"/>	
					<input type="hidden" name="email" id="email" />
				</td>
			</tr>
		
			<tr id="RowEquipe" style="background:#C0C0C0;">
				<td colspan="4" >
					<table  id="TableEquipe" style="background:#C0C0C0;display:None">
						<tr>
							<td style="padding: 10px;padding-left: 20px;">
								Nom Equipe:
							</td>
							<td style="padding:5px; Background:lightblue;">
								<input type="text"  name="NomEquipe" id="NomEquipe" tabindex="201"    />
							</td>
							<td style="padding: 10px;padding-left: 20px; font-size:10px;">
								Type _> 1:Equipe, 2:Duo , 3:entreprise
							</td>
							<td style="padding:5px; Background:lightblue; width :50px" >
								<input style="width :40px" type="text" name="TypeEquipe" id="TypeEquipe" tabindex="202"    />
							<td>
						 </tr>
					</table>
				</td>
			</tr>
		</table>
		<div  id="divDepartForRunner" style="padding:30px;display:flex;flex-direction: column">

		</div>
		<div style="padding:30px;background:#EEEEEE;display:flex;flex-direction: column">
						<!-- Emplacement des départs trouvé -->
					
		
					
		<div>
		<div id="Paradisc1" style="display:none" >	
            <h2 id="disc1" > </h2>
            <p  id="lblNomDisc1" ><label for="NomDisc1" >Nom et prénom*:</label> 
			<input type="text" name="NomDisc1" id="NomDisc1" tabindex="202"   />
        	<input type="text" name="PrenomDisc1" id="PrenomDisc1" tabindex="203"/></p>
         <!--   <p  id="lblSexeDisc1" ><label for="SexeDisc1">Sexe *:</label> 
            <select id="SexeDisc1"   name="SexeDisc1"  tabindex="204">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>
            </p>-->
        </div>

        <div id="Paradisc2" style="display:none" >	
            <h2 id="disc2" > </h2>
            <p  id="lblNomDisc2"><label for="NomDisc2" >Nom *:</label> 
				<input type="text" name="NomDisc2" id="NomDisc2" tabindex="204"   />
			 	<input type="text" name="PrenomDisc2" id="PrenomDisc2" tabindex="210"/>
			</p>
       <!--     <p  id="lblSexeDisc2" ><label for="SexeDisc2">Sexe *:</label> 
            <select id="SexeDisc2"   name="SexeDisc2"  tabindex="214">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>-->
            </p>
        </div>

        <div id="Paradisc3" style="display:none" >	
            <h2 id="disc3" > </h2>		
            <p id="lblNomDisc3" ><label for="NomDisc3"  >Nom *:</label> 
			<input type="text" name="NomDisc3" id="NomDisc3" tabindex="305"   />
            <input type="text" name="PrenomDisc3" id="PrenomDisc3" tabindex="310"/></p>
          <!--   <p  id="lblSexeDisc3"><label for="SexeDisc3">Sexe *:</label> 
           <select id="SexeDisc3"  name="SexeDisc3"  tabindex="314">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>
            </p>-->
        </div>

        <div id="Paradisc4" style="display:none" >	
            <h2 id="disc4" > </h2>		
            <p id="lblNomDisc4"><label for="NomDisc4"  >Nom *:</label> 
			<input type="text" name="NomDisc4" id="NomDisc4" tabindex="315"   />
            <input type="text" name="PrenomDisc4" id="PrenomDisc4" tabindex="320"/>
		</p>		
        <!--    <p  id="lblSexeDisc4" ><label for="SexeDisc4">Sexe *:</label> 
            <select id="SexeDisc4"   name="SexeDisc4"  tabindex="324">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>
            </p>-->
        </div>

        <div id="Paradisc5" style=" display:none" >	
            <h2 id="disc5"> </h2>		
            <p id="lblNomDisc5" ><label for="NomDisc5"  >Nom *:</label> 
			<input type="text" name="NomDisc5" id="NomDisc5" tabindex="325"   />
            <input type="text" name="PrenomDisc5" id="PrenomDisc5" tabindex="330"/></p>		
         <!--   <p  id="lblSexeDisc5"><label for="SexeDisc5">Sexe *:</label> 
            <select id="SexeDisc5"   name="SexeDisc5"  tabindex="334">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>
            </p>-->
        </div>
  
        <div id="Paradisc6" style="display:none" >	
            <h2 id="disc6" > </h2>		
            <p id="lblNomDisc6"><label for="NomDisc6"  >Nom *:</label> 
			<input type="text" name="NomDisc6" id="NomDisc6" tabindex="335"   />
			<input type="text" name="PrenomDisc6" id="PrenomDisc6" tabindex="340"/></p>	
           <!-- <p  id="lblSexeDisc6" ><label for="SexeDisc6">Sexe *:</label> 
            <select id="SexeDisc6"   name="SexeDisc6"  tabindex="344">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>
            </p>-->
        </div>

		<div id="ParaRemarques" style="visibility:hidden; display:none" >	
            <p id="lblRemarques"><label for="NomRemarques"  >Nom et prénom des équipiers supplémentaire *:</label> <input type="textarea" name="Remarques" id="Remarques" tabindex="336"   /></p>
		</div>
	
	<table 	style="width:100%;margin-top: 20px;" id="lblNbrEtape">
		<tr style="background:#C0C0C0;padding:20px;" >
			<td style="width: 40%;padding: 10px;padding-left: 20px;">
				Etapes:
			</td> 
			<td>
				<input type="text" name="NbrEtape" id="NbrEtape" tabindex="410"    />
			</td>
		</tr>
			<tr style="background:#C0C0C0;padding:20px;" >
			<td style="width: 40%;padding: 10px;padding-left: 20px;">
				Paiement:
			</td> 
			<td>
				<input type="text" name="Payer" id="Payer" tabindex="410"    />
				<input type="text" name="Prix" id="Prix" readonly= "true" tabindex="410"    />
			</td>
		</tr>
	
				<!---------- CHOIC TARIFS _______________-->
		<tr style="background:#C0C0C0;padding:20px;" >
			<td style="width: 40%;padding: 10px;padding-left: 20px;">
				E-mail:
			</td> 
			<td>
				<input type="text" name="mail" id="mail" tabindex="410"    />
			</td>
		</tr>
		<tr style="background:#C0C0C0;padding:20px;" >
			<td style="width: 40%;padding: 10px;padding-left: 20px;">
				Club:
			</td> 
			<td>
				<input type="text" name="club" id="club" tabindex="410"    />
			</td>
		</tr>
	</table>
</form>

<input type="button" style="visibility:hidden;height:40px;font-size:160%;"   id="ButtonDeleteFormulaire"   class="ButtonResultat"  value="Supression du coureur" onclick="funConfirmResetCoureur()" style= " width: 100px; height: 50px";>  </br>
			

		<!----------Information Delete coureur _______________-->
		<table 	style="width:100%;visibility:hidden; display:none; margin-top: 20px;" id="lblInfoDeleteCoureur">
		<tr>

			<td>
			<input type="button" style="height:40px;font-size:160%;"  id="ButtonConfirmDeleteFormulaire"   class="ButtonResultat"  value="Confirmer vous la Supression du coureur" onclick="funDeleteCoureur()" style= " width: 100px; height: 50px";>  </br>
				</td>
		</tr>
	</table>
	
	
	<p id="lblInformation" style="visibility:hidden; display:none;padding:5px; border-style: solid; border-color: black; font-size:160%;background:#fa8a8a "></p>	

	 <div style="display :none;" ><label for="nom">Prix:</label> <input type="text" name="PrixDepart" id="PrixDepart" tabindex="510"  readonly  />CHF</div>
	  <center>

</div>
	</div>
</div>	
</div>
	<div id="DivListeCoureurInscrits">
<h2>Liste des  personnes inscrites </h2>
<p>
<form method="get"  id="FormulaireFindRacer" name="FormulaireFindRacer">
	<input type="hidden" name="NomCourse" id="NomCourse"  value= "<?php echo $NOM_COURSE.$ANNEE_COURSE?>" />
  	<input Type="text"  style="font-size:24px" name="FindRacer" id="FindRacer" />
  	<button type="button" class="ButtonResultat" onclick="ReadMysqlCoureur()">	<i class='fa fa-search' ></i></button>
</form>
</p>
<p>
 Nombre athlètes trouvé: <a id="TotalFind"> </a>
</p>
<table  style="width: 80%" id ="TableListCoureurs">
</table>
		</center>
</div>


<!---*************************************************
                Liste des parcours de la course
*********************************************************!---->
<script>
		// true = un coureur a été sélectionné, la prochaine écriture remplace la recherche
	var nouvelleRecherche = false;
	const textInputValue = document.getElementById("FindRacer");
// Remettre vierge le formulaire coureur
function ResetCoureur()
{
  // Vider tous les champs
  var champs = [
    "IDCoureur", "num_dossard", "nom", "prenom", "date", "sexe",
    "adresse", "zip", "ville", "pays", "email", "mail", "club",
    "NomDepart", "NomParcours", "NomCat", "NumCat",
    "NomEquipe", "TypeEquipe", "NbrEtape", "Payer", "Prix", "Remarques"
  ];
  for (var i = 1; i <= 6; i++) {
    champs.push("NomDisc" + i, "PrenomDisc" + i);
  }
  champs.forEach(function (id) {
    var champ = document.getElementById(id);
    if (champ) champ.value = "";
  });

  // Désélectionner les boutons de genre
  ["SexeHomme", "SexeDame"].forEach(function (id) {
    var bouton = document.getElementById(id);
    bouton.classList.remove("ButtonResultatSelected");
    bouton.classList.add("ButtonResultat");
  });

  // Oublier le coureur et les départs précédents
  CoureurFind = new Object();
  document.getElementById("divDepartForRunner").innerHTML = "";

  // Cacher le message, les boutons et le formulaire
  document.getElementById("lblInformation").innerHTML = "";
  ["lblInformation", "ButtonSendFormulaire", "ButtonDeleteFormulaire", "lblInfoDeleteCoureur"].forEach(function (id) {
    var element = document.getElementById(id);
    element.style.display = "none";
    element.style.visibility = "hidden";
  });
  document.getElementById("FormulaireCoureur").style.display = "none";

  // Réafficher la liste
  document.getElementById("DivListeCoureurInscrits").style.display = "block";
}

function selectionnerRecherche()
{
  if (nouvelleRecherche) textInputValue.select();
}

textInputValue.addEventListener("focus", selectionnerRecherche);
textInputValue.addEventListener("click", selectionnerRecherche);

textInputValue.addEventListener("input", function () {
  nouvelleRecherche = false;
  ReadMysqlCoureur();
});

function esc(t) {
  return String(t == null ? "" : t)
    .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}

// Lecture de la liste des inscrits
function ReadMysqlCoureur()
{
	textInputValue.focus();
  var table1 = document.getElementById("TableListCoureurs");
  table1.classList.add("tableau-inscrits");
  table1.innerHTML =
      "<thead><tr>"
    + "<th>N°</th><th>Nom</th><th>Année</th><th>Localité</th><th>Parcours</th><th>Départ</th>"
    + "<th>Paiement</th><th>Étapes</th><th>Prix</th><th>Souvenir</th><th></th>"
    + "</tr></thead>";
  var tbody = document.createElement("tbody");
  table1.append(tbody);

  var FormValue = document.getElementById("FormulaireFindRacer");
  FormValue.action = "/../../../actions/action-search-register-On-Race.php";

  $('FormulaireFindRacer').request({
    onComplete: function (transport) {
      val = transport.responseText.evalJSON();
      var nbH = 0, nbD = 0;

      for (var j = 0; j < val.length && j < 100; j++) {
        var Coureur = val[j];
        var dame = (Coureur.sexe == "D");
        if (dame) nbD++; else nbH++;

        // Valeurs calculées
        var sansDossard = (Coureur.NumDossard == "0" || Coureur.NumDossard == "" || Coureur.NumDossard == null);
        var txtPaiement = String(Coureur.Payer || "").toLowerCase();
		var classePaiement = "paiement-autre";
		if (txtPaiement.indexOf("pay") == 0)     classePaiement = "paiement-ok";       // Payé
		if (txtPaiement.indexOf("attente") >= 0) classePaiement = "paiement-attente";  // En attente

        var nom = esc(Coureur.Nom) + " " + esc(Coureur.Prenom);
        if (Coureur.NomEquipe && Coureur.NomEquipe.length > 0) {
          nom += "<span class='equipe'>" + esc(Coureur.NomEquipe) + "</span>";
        }

        // Ligne
        var ligne = document.createElement("tr");
        ligne.classList.add("ligne-inscrit", dame ? "coureur-dame" : "coureur-homme");
        ligne.dataset.value = Coureur.ID;

        ligne.innerHTML =
            "<td class='col-dossard'><span class='dossard " + (sansDossard ? "dossard-manquant" : "dossard-ok") + "'>"
          +   (sansDossard ? "—" : esc(Coureur.NumDossard)) + "</span></td>"
          + "<td class='col-nom'>" + nom + "</td>"
          + "<td>" + esc(Coureur.DateNaissance) + "</td>"
          + "<td>" + esc(Coureur.localite) + "</td>"
          + "<td>" + esc(String(Coureur.parcours || "").substring(1)) + "</td>"
          + "<td>" + esc(String(Coureur.NomDepart || "").substring(1)) + "</td>"
        + "<td><span class='paiement " + classePaiement + "'>"
+   (classePaiement == "paiement-attente" ? "<i class='fa fa-clock-o'></i> " : "")
+   esc(Coureur.Payer) + "</span></td>"
          + "<td class='col-petit'>" + esc(Coureur.NombreCreditUtilise) + "/" + esc(Coureur.NbrEtape) + "</td>"
          + "<td class='col-prix'>" + esc(Coureur.Prix) + "</td>"
          + "<td class='col-prix'>" + esc(Coureur.PrixSouvenir) + "</td>"
          + "<td class='col-edit'><i class='fa fa-edit'></i></td>";

        ligne.addEventListener("click", function () {
          SelectCoureurInscrit(this.dataset.value);
        });

        tbody.append(ligne);
      }

      if (val.length == 0) {
        tbody.innerHTML = "<tr><td colspan='12' style='text-align:center'>Aucun coureur trouvé</td></tr>";
      }

      	// Totaux
      	document.getElementById("TotalFind").textContent =
    	val.length > 100 ? "100 affichés sur " + val.length : val.length;

    }
  });
}
// Sélection départ dans le formulaire
function  SelectDepart(evt)
{	

	var ButtonParcours	= document.getElementsByName("buttonParcours");
	for(var i = 0; i < ButtonParcours.length; i++) 
	{
	
		ButtonParcours[i].classList.add("ButtonResultat");
 		ButtonParcours[i].classList.remove("ButtonResultatSelected");

	}
	
	document.getElementById(evt).classList.remove("ButtonResultat");
	document.getElementById(evt).classList.add("ButtonResultatSelected");
	document.getElementById("NomDepart").style.backgroundColor="#FFFFFF";
	
	var tabOption = evt.split(';');
	var ParcoursObj = ArrayParcours[tabOption[6] ];
	var DepartObj = ParcoursObj.ArrayDepart[tabOption[0]];
		
	document.getElementById("NomDepart").value = tabOption[2] ;
	document.getElementById("NomParcours").value = tabOption[5] ;
	document.getElementById("NomCat").value = tabOption[3] ;
	document.getElementById("NumCat").value = tabOption[4] ;	
	
	//********* initialisatino des champs **********************/
	document.getElementById("Paradisc1").style.display = "none" ;
	document.getElementById("Paradisc2").style.display = "none" ;
	document.getElementById("Paradisc3").style.display = "none";
	document.getElementById("Paradisc4").style.display = "none" ;
	document.getElementById("Paradisc5").style.display = "none" ;
	document.getElementById("Paradisc6").style.display = "none" ;
	document.getElementById("ParaRemarques").style.display = "none" ;

	document.getElementById("TableEquipe").style.visibility = "hidden" ;
	document.getElementById("TableEquipe").style.display  = "none" ;

	xEquipe = false;

	var CatOBj = DepartObj.info.ListCategorie.ListItem[tabOption[1]];
		
		// Affichage bouton envoie formulaire
		document.getElementById("ButtonSendFormulaire").style.display  = "block" ;
		document.getElementById("ButtonSendFormulaire").style.visibility = "visible" ;
		document.getElementById("ButtonDeleteFormulaire").style.display  = "block" ;
		document.getElementById("ButtonDeleteFormulaire").style.visibility = "visible" ;
}

// Fait apparait bouton de confirmation de supression
function funConfirmResetCoureur()
{
	document.getElementById("lblInfoDeleteCoureur").style.display  = "block" ;
		document.getElementById("lblInfoDeleteCoureur").style.visibility = "visible" ;
}	
// Supression coureur dans la base de donnée de la liste de départ
function funDeleteCoureur()
{
	FormValue = document.getElementById("FormulaireCoureur");
	FormValue.action="/../../../actions/action-cart-delete.php";
	document.getElementById("lblInfoDeleteCoureur").style.display  = "none" ;
		document.getElementById("lblInfoDeleteCoureur").style.visibility = "hidden" ;
	$('FormulaireCoureur').request({
			onComplete: function(transport){

				val =transport.responseText.evalJSON();

				console.log(val);

				if (val == 10)
				{
					console.log("Reset");
					ResetCoureur();
					ReadMysqlCoureur();
				}

			}
	});
}

function SelectCoureurInscrit(e) {
	nouvelleRecherche = true;
	document.getElementById("DivListeCoureurInscrits").style.display  = "none" ;
	document.getElementById("IDCoureur").value = e;
	console.log("SelectCoureurInscrit: "+e)
	if (document.getElementById("IDCoureur").value.length > 0)
	{
		console.log("Function id coureur ok");
		FormValue = document.getElementById("FormulaireCoureur");
		FormValue.action="/../../../actions/action-find-register-racer-with-id.php";
		$('FormulaireCoureur').request({
			onComplete: function(transport){
				console.log(transport);
				 val =transport.responseText.evalJSON();
				 console.log("Function Find Coureur ID Find");
				 

		        for (var j = 0; j < val.length && j < 5;j++) 
				{		
					CoureurFind = val[0];
					
					document.getElementById("FormulaireCoureur").style.display  = "block" ;	
					console.log(val[0]);
					if (CoureurFind.NumDossard == "0")
					{
						document.getElementById("num_dossard").style.backgroundColor = "orange";
					}
					else
					{
						document.getElementById("num_dossard").style.backgroundColor = "lightgreen";
					}
					if (CoureurFind.Payer != "Payé")
					{
						document.getElementById("Payer").style.backgroundColor = "orange";
					}
					else
					{
						document.getElementById("Payer").style.backgroundColor = "lightgreen";
					}
					document.getElementById("nom").value = CoureurFind.Nom;
					document.getElementById("prenom").value = CoureurFind.Prenom;
					document.getElementById("date").value = CoureurFind.DateNaissance;
					document.getElementById("adresse").value = CoureurFind.adresse;
					document.getElementById("email").value = CoureurFind.mail ;
					document.getElementById("zip").value = CoureurFind.npa ;
					document.getElementById("ville").value = CoureurFind.localite ;
					document.getElementById("club").value = CoureurFind.club ;
					document.getElementById("NomParcours").value = CoureurFind.parcours ;
					document.getElementById("NomDepart").value = CoureurFind.NomDepart ;
					document.getElementById("NumCat").value = CoureurFind.NumCategorie ;
					document.getElementById("NomCat").value = CoureurFind.NomCategorie ;
					document.getElementById("NbrEtape").value = CoureurFind.NbrEtape ;
					document.getElementById("Payer").value = CoureurFind.Payer ;
					if (CoureurFind.Prix > 0)
					{
						document.getElementById("Prix").value = CoureurFind.Prix  ;
					}
					document.getElementById("NomEquipe").value = CoureurFind.NomEquipe ;
					document.getElementById("TypeEquipe").value = CoureurFind.TypeEquipe ;
					document.getElementById("mail").value = CoureurFind.mail ;
					document.getElementById("ButtonSendFormulaire").value = "Valider" ;
					document.getElementById("ButtonSendFormulaire").style.display  = "block" ;
					document.getElementById("ButtonSendFormulaire").style.visibility = "visible" ;
		
					document.getElementById("ButtonDeleteFormulaire").style.display  = "block" ;
					document.getElementById("ButtonDeleteFormulaire").style.visibility = "visible" ;
					document.getElementById("divDepartForRunner").style.display  = "flex" ;	
					document.getElementById("sexe").value = CoureurFind.sexe;	

					if (  CoureurFind.NbrEtape.length > 0 )
					{
						document.getElementById("lblNbrEtape").style.visibility = "visible" ;
						document.getElementById("lblNbrEtape").style.display  = "table" 
					}	
					 

					if (CoureurFind.sexe == "D")
					{
						SelectSexe(false);
					}
					else
					{
						SelectSexe(true)
					}

					// Si le coureur à déjà un dossard attribué
					if (parseInt(CoureurFind.NumDossard )>0)
					{
						document.getElementById("num_dossard").value = CoureurFind.NumDossard;
					}
					else
					{
						console.log("local storage find");
						if (localStorage.length> 0)
						{
							console.log("local storage find 2");
							// Transfrome clé en objet 
							if (  document.getElementById("TypelocalStorage").value  == "")
							{
								// Fonction désactivée
							}
							else if (  document.getElementById("TypelocalStorage").value  == "DEPART")
							{
								console.log("LOCALSTORAGE DEPART");
								var NumDossard = localStorage.getItem(document.getElementById("NomDepart").value);
							}
							else if (  document.getElementById("TypelocalStorage").value == "PARCOURS")
							{
								console.log("LOCALSTORAGE Parcours");
								var NumDossard = localStorage.getItem(document.getElementById("NomParcours").value);
							}
							else
							{
								console.log("LOCALSTORAGE global");
								var NumDossard = localStorage.getItem(<?php echo json_encode($NOM_COURSE. $ANNEE_COURSE ); ?>);
							}

							// Si la clé existe 
							if (NumDossard != null)
							{
								console.log(NumDossard);
								document.getElementById("num_dossard").value = parseInt(NumDossard) + 1;
							}
						}
					}
				}
			}
		});
	}

 }
 	// évenement ajout colonne dans tableau
function SelectSexe(Sexe)
{
	var inputSexe = document.getElementById("sexe");
	var inputDame = document.getElementById("SexeDame");
	var inputHomme = document.getElementById("SexeHomme");

	if (Sexe)
	{
		inputHomme.classList.remove("ButtonResultat");
		inputHomme.classList.add("ButtonResultatSelected");	

		inputDame.classList.remove("ButtonResultatSelected");
		inputDame.classList.add("ButtonResultat");	

		inputSexe.value = "H";
	}
	else
	{
		inputDame.classList.remove("ButtonResultat");
		inputDame.classList.add("ButtonResultatSelected");	

		inputHomme.classList.remove("ButtonResultatSelected");
		inputHomme.classList.add("ButtonResultat");	

		inputSexe.value = "D";
	}
	ListeDepartNoForm();
}
// Selon coordonnée du corueur départ disponible sans vérificatino que le champs sexe est bien remplie
function  ListeDepartNoForm()
{
	console.log("function ListeDepartNoForm")
	liste_depart(document.getElementById("FormulaireCoureur"),false);
}
// Contrôle que le formulaire est remplie correctement
function check() 
{
	var coureur =  new Object();
    f1 =  document.getElementById("FormulaireCoureur");
	
	if (f1.nom.value.length<3) {
		f1.nom.style.background = "red";
		f1.nom.focus();
		return false;
	}
	else
	{
		f1.nom.style.background = "white";
	}

	coureur.nom = f1.nom.value;

	if (f1.prenom.value.length<3)
	{
		f1.prenom.style.background = "red";
		f1.prenom.focus();
		return false;
	}
	else
	{
		f1.prenom.style.background = "white";
	}

	coureur.prenom = f1.prenom.value;


	coureur.email = f1.email.value;
	coureur.adresse = f1.adresse.value;
	coureur.zip = f1.zip.value;
	coureur.ville = f1.ville.value;
	coureur.NomDepart = f1.NomDepart.value;

	if (f1.NomParcours.value.length<1) {
		alert("Merci d'indiquer le type de votre parcours");
		f1.NomParcours.focus();
		return false;
	}

	coureur.NomParcours = f1.NomParcours.value;


		if (f1.date.value.length!=4) {
			alert("Merci d'indiquer votre date de naissane ex: 1988");
		f1.date.focus();
		return false;
	}

	coureur.date = f1.date.value;


		if (f1.sexe.value.length<1) {
		alert("Merci d'indiquer votre sexe");
		f1.sexe.focus();
		return false;
	}
	
	coureur.sexe = f1.sexe.value;
	var FormCoureur =document.getElementById("FormulaireCoureur");

	AddInscriptionOrModify();
	

}
function AddInscriptionOrModify()
{
	var FormCoureur =document.getElementById("FormulaireCoureur");
	// modification inscription
	FormCoureur.action="/../../../actions/action-register-update.php";
		

	$('FormulaireCoureur').request({
			onComplete: function(transport){
				console.log("Request update value");
	 			 console.log(transport);
				 val =transport.responseText.evalJSON();
			

				if (val == -9999)
				{
					var lblinfo = document.getElementById("lblInformation");
						lblinfo.style.visibility = "visible" ;
						lblinfo.style.display  = "block" ;
						lblinfo.innerHTML = "Numéro déjà existant";
				
				}
				else
				{
					 // Ecriture numéro de dossard sur mémoire chache du navigateur afin de deviner le numéro suivant a enregistrer
	
					//!! Todo selon paramètrage si numéro de dossard est par départ / Parcours ou global
					if ( document.getElementById("TypelocalStorage").value   == "")
					{
						console.log("local storage disable");
					}
					else if (  document.getElementById("TypelocalStorage").value   == "DEPART")
					{
						localStorage .setItem(document.getElementById("NomDepart").value ,document.getElementById("num_dossard").value);
						console.log("local storage départ");
					}
					else if ( document.getElementById("TypelocalStorage").value   == "PARCOURS")
					{
						localStorage.setItem(document.getElementById("NomParcours").value ,document.getElementById("num_dossard").value);		
						console.log("local storage parcours");
					}
					else
					{
						console.log("local storage global");
						localStorage.setItem( <?php echo json_encode($NOM_COURSE. $ANNEE_COURSE ); ?>  ,document.getElementById("num_dossard").value);
					}
					//
					document.getElementById("FormulaireCoureur").style.display  = "none" ;	
					document.getElementById("DivListeCoureurInscrits").style.display  = "block" ;

					// Lecture base de donnée mysql 
					ReadMysqlCoureur();
					// Remise à zéro formulaire
					ResetCoureur();
				}
			}
		});
}

function RelaisSelected(CatOBj,DepartObj ,Coureur)
{
	console.log("Function relais selected");
	console.log(Coureur);
	// Si on peut s'inscrire par équipe dans la catégorie
	if ((CatOBj.Equipe != null && CatOBj.Equipe.Value == true) || (CatOBj.Relais != null && CatOBj.Relais.Value == true))
	{
		xEquipe = true; // Utile pour nombre de t-shirt spécial Jura défi
		document.getElementById("TableEquipe").style.visibility = "visible" ;
		document.getElementById("TableEquipe").style.display  = "table" ;	
		// Tableau qui regroupe toute les  discipline des étapes
		var ArrayDiscipline = [];
		for (var j = 0; j < DepartObj.ArrayEtape.length; j++)
		{
			
			var EtapeObj = DepartObj.ArrayEtape[j];
			console.log(EtapeObj);
			if (EtapeObj.info.ListDiscipline != null)
			{
			
				for (var h = 0; h < EtapeObj.info.ListDiscipline.ListItem.length; h++)
				{
					
					ArrayDiscipline.push(EtapeObj.info.ListDiscipline.ListItem[h]);
				}
			}
		}
		// affichage des champs au fromulaire pour inscrire chaque coureur
		console.log(ArrayDiscipline);
		if (ArrayDiscipline.length > 1)
		{
			document.getElementById("NomEquipe").style.display  = "block" ;
		}
		for(var iDiscipline=0; iDiscipline < ArrayDiscipline.length ; ++iDiscipline) 
		{
			Disc = new Object();
			Disc =	ArrayDiscipline[iDiscipline];

			switch(iDiscipline) 
			{
				case 0:
				if (ArrayDiscipline.length > 1)
				{
					document.getElementById("Paradisc1").style.display  = "block" ;
					text = Disc.Nom._Value;
					if (Disc.Distance != null && Disc.Distance._Value.length > 0)
					{
					text	+" / "+ Disc.Distance._Value ;
					}
					if (Disc.Deniv != null && Disc.Deniv._Value.length > 0)
					{
					text	+" / "+ Disc.Deniv._Value ;
					}
					document.getElementById("disc1").innerHTML = text;
					document.getElementById("NomDisc1").value = Coureur.NomDisc1;
					document.getElementById("PrenomDisc1").value = Coureur.PrenomDisc1;
				}
				break;
				case 1:
					document.getElementById("Paradisc2").style.visibility = "visible" ;
					document.getElementById("Paradisc2").style.display  = "block" ;
						text = Disc.Nom._Value;
					if (Disc.Distance != null &&  Disc.Distance._Value.length > 0)
					{
					text	+" / "+ Disc.Distance._Value ;
					}
					if (Disc.Deniv != null && Disc.Deniv._Value.length > 0)
					{
					text	+" / "+ Disc.Deniv._Value ;
					}
					document.getElementById("disc2").innerHTML = text;
					document.getElementById("NomDisc2").value = Coureur.NomDisc2;
					document.getElementById("PrenomDisc2").value = Coureur.PrenomDisc2;
				break;
				case 2:
				
					document.getElementById("Paradisc3").style.visibility = "visible" ;
					document.getElementById("Paradisc3").style.display  = "block" ;
					text = Disc.Nom._Value;
					if (Disc.Distance != null &&  Disc.Distance._Value.length > 0)
					{
					text	+" / "+ Disc.Distance._Value ;
					}
					if (Disc.Deniv != null && Disc.Deniv._Value.length > 0)
					{
					text	+" / "+ Disc.Deniv._Value ;
					}
					document.getElementById("disc3").innerHTML = text;
					document.getElementById("NomDisc3").value = Coureur.NomDisc3;
					document.getElementById("PrenomDisc3").value = Coureur.PrenomDisc3;
					break;
				case 3:
				
					document.getElementById("Paradisc4").style.visibility = "visible" ;
					document.getElementById("Paradisc4").style.display  = "block" ;
					text = Disc.Nom._Value;
					if (Disc.Distance != null &&  Disc.Distance._Value.length > 0)
					{
					text	+" / "+ Disc.Distance._Value ;
					}
					if (Disc.Deniv != null && Disc.Deniv._Value.length > 0)
					{
					text	+" / "+ Disc.Deniv._Value ;
					}
					document.getElementById("disc4").innerHTML = text;
					document.getElementById("NomDisc4").value = Coureur.NomDisc4;
					document.getElementById("PrenomDisc4").value = Coureur.PrenomDisc4;
					break;
				case 4:
					document.getElementById("Paradisc5").style.visibility = "visible" ;
					document.getElementById("Paradisc5").style.display  = "block" ;
					text = Disc.Nom._Value;
					if (Disc.Distance != null &&  Disc.Distance._Value.length > 0)
					{
					text	+" / "+ Disc.Distance._Value ;
					}
					if (Disc.Deniv != null && Disc.Deniv._Value.length > 0)
					{
					text	+" / "+ Disc._Value.Deniv ;
					}
					document.getElementById("disc5").innerHTML = text;
					document.getElementById("NomDisc5").value = Coureur.NomDisc5;
					document.getElementById("PrenomDisc5").value = Coureur.PrenomDisc5;
				break;
				case 5:
					document.getElementById("Paradisc6").style.visibility = "visible" ;
					document.getElementById("Paradisc6").style.display  = "block" ;
					text = Disc.Nom._Value;
					if (Disc.Distance != null &&  Disc.Distance._Value.length > 0)
					{
					text	+" / "+ Disc.Distance._Value ;
					}
					if (Disc.Deniv != null && Disc.Deniv._Value.length > 0)
					{
					text	+" / "+ Disc.Deniv._Value ;
					}
					document.getElementById("disc6").innerHTML = text;
					document.getElementById("NomDisc6").value = Coureur.NomDisc6;
					document.getElementById("PrenomDisc6").value = Coureur.PrenomDisc6;
				break;
			}
		}		
	}
	
}
// Recherche les départ compatible pour la personnne inscrite
function liste_depart(f,CheckSexe) 
{
		console.log(" fonction Liste Depart");
var lblinfo = document.getElementById("lblInformation");
  lblinfo.style.display = "none";


	// Rendre invisible les différents champs lors de l'initialisation 
  ["Paradisc1", "Paradisc2", "Paradisc3", "Paradisc4", "Paradisc5", "Paradisc6", "TableEquipe"].forEach(function (id) {
    document.getElementById(id).style.display = "none";
  });

	var sel = document.getElementById("NomDepart");
	var lbl = document.getElementById("lblDepart");
	var bpSend = document.getElementById("ButtonSendFormulaire");

	var bpPartenaire = document.getElementById("Partenaire");
	var ICounterCat = 0;

	var MemDataSet = "";
	// Obtention année en cours
	var dateNow = new Date().getFullYear();
	console.log("Liste Depart 44");
	// Vérification que le champs de date est dans la plage possible
	if (f.date.value.length==4 && parseInt(f.date.value ) > 1900  && parseInt(f.date.value) <=dateNow) 
	{
        f.date.style.background = "white";
		console.log("Liste Depart 45");
		console.log(f);
		if (f.sexe.value.length > 0 && f.sexe.value == "D" || f.sexe.value == "H")
		{
			sexe = f.sexe.value;
			// Tableau depart possible pour ces indication
			var divDepart =	document.getElementById("divDepartForRunner");
				divDepart.innerHTML = "";


			console.log("Nbr Parcours"+ ArrayParcours.length);
			// Scan chaque départ
			for(var iParcours=0; iParcours<ArrayParcours.length; ++iParcours) 
			{
					
				var nbrDepart = ArrayParcours[iParcours].ArrayDepart.length;
				console.log("Nbr depart"+nbrDepart);
				//Scan de chaque départ
				for(var iDepart=0; iDepart<nbrDepart; ++iDepart) 
				{
					
					var DepartObj = ArrayParcours[iParcours].ArrayDepart[iDepart];
					
					// Scan de chaque catégorie du départ 
					for(var iCategorie=0; iCategorie<DepartObj.info.ListCategorie.ListItem.length; ++iCategorie) 
					{	

						var Cat = new Object();
						Cat = DepartObj.info.ListCategorie.ListItem[iCategorie];

						// Si Catégorie possible pour la personne choisie
						if ((sexe== Cat.SexeCategorie._Value || Cat.SexeCategorie._Value == "M") &&  (  parseInt(f.date.value) >= Cat.debutAnnee._Value ) && (parseInt(f.date.value)<=  Cat.finAnnee._Value ))
						{

							var buttonParcours = document.createElement("button");
							buttonParcours.type = "button";
							buttonParcours.classList.add("ButtonResultat");
							buttonParcours.name = "buttonParcours"; 
							MemDataSet =  iDepart +";"+iCategorie + ";"+ DepartObj.Nom + ";"+ Cat.NomCategorie._Value+ ";" + Cat.NumCategorie._Value + ";"+ ArrayParcours[iParcours].nom  + ";"+ iParcours;
							buttonParcours.id = iDepart +";"+iCategorie + ";"+ DepartObj.Nom + ";"+ Cat.NomCategorie._Value+ ";" + Cat.NumCategorie._Value + ";"+ ArrayParcours[iParcours].nom  + ";"+ iParcours;
							// Text infomratif sur le bouton
							buttonParcours.innerHTML = ArrayParcours[iParcours].nom   + " " +Cat.NomCategorie._Value+" "+Cat.debutAnnee._Value+" - "+Cat.finAnnee._Value;
							// Infomration du départ donnée au bouton 
							buttonParcours.dataset.value = iDepart +";"+iCategorie + ";"+ DepartObj.Nom + ";"+ Cat.NomCategorie._Value+ ";" + Cat.NumCategorie._Value + ";"+ ArrayParcours[iParcours].nom  + ";"+ iParcours;


							// Comparaison si le coureur à modifié est déjà sur ce départ 
							var sDepartCoureurFind =  CoureurFind.parcours +";" + CoureurFind.NomDepart+";"+CoureurFind.NumCategorie;
				
							var sDepartRead =  ArrayParcours[iParcours].nom +";" + DepartObj.Nom+";"+Cat.NumCategorie._Value;
								console.log("Cat find");
							console.log(sDepartCoureurFind);
							console.log(sDepartRead);
								
							if (sDepartCoureurFind == sDepartRead)
							{
								buttonParcours.classList.add("ButtonResultatSelected");
								console.log("Départ sélected");
								DepartObjSelected = DepartObj;
								console.log(DepartObj);
								console.log(Cat);
								RelaisSelected(Cat,DepartObj,CoureurFind );
								
								// Si Duo ou équipe // BCJ Challenge
								if (DepartObj.info.NombrePersonneMaxDuo._Value > 1 || DepartObj.info.NombrePersonneMaxEquipe._Value > 1)
								{
									document.getElementById("TableEquipe").style.display  = "table" ;					
								}
							}
							else
							{
								buttonParcours.classList.add("ButtonResultat");
							}

							buttonParcours.addEventListener("click", function() { SelectDepart(this.dataset.value); } );
							divDepart.append(buttonParcours);
							console.log("append divdepart");
							console.log(divDepart);
							console.log(buttonParcours);
							ICounterCat++;

						}
					}
				
				}

			}
						// SI il existe aucune catégorie
			var lblinfo = document.getElementById("lblInformation"); 
			if (ICounterCat == 0)
			{
				console.log("Liste Depart 3");
				// Valeurs incorect pour ce dÃ©part 
				bpSend.style.visibility = "hidden" ;
				sel.style.visibility = "hidden" ;
				document.getElementById('date').style.backgroundColor="#fa8a8a";
				document.getElementById('NomParcours').style.backgroundColor="#fa8a8a";
				lblinfo.style.visibility = "visible" ;
				lblinfo.style.display  = "block" ;
				lblinfo.value= "";
				
			// ajoute le noeud texte au nouveau div crÃ©Ã©
			//	Div.value = "Aucune catÃ©gorie existe sur ce parcours pour cette annÃ©e de naissance";
			}
			else if (ICounterCat == 1)
			{
				console.log("Liste Depart4");
				SelectDepart( MemDataSet);
			}
			else 
			{
			
			//	ChoiceDepart(f);
			}
		}
		
	}
	else
	{
		f.date.style.background = "red";
		f.date.focus();
	
	}
}
ReadMysqlCoureur();


// LEcture au démarrage de la page web
	//ReadLocalStorage() ;
</script>
   
</div>

</body>
</html>