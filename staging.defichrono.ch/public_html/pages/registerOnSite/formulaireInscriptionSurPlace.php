<?php
	require_once __DIR__ . "/../../includes/registerManager-header.php";	
    require_once __DIR__ . "/../../includes/MysqlConnect.php";	
	require_once __DIR__ . "/../../includes/dataRaceSelected.php";
?>
</script>

<div id="corps">
<Fieldset>
<div id="formulaire">
<form method="get"  id="FormulaireLastID" name="FormulaireLastID"  >
<input type="hidden" name="IDCoureur" id="IDCoureur"  />
</form>
<form method="get"  id="FormulaireCoureur" name="FormulaireCoureur"  >
	<input type="hidden" name="NomCourse" id="NomCourse"  value= "<?php echo $NOM_COURSE.$ANNEE_COURSE ?>" />
	<input type="hidden" name="NumCat" id="NumCat" />
	<input type="hidden" name="IdRaceSelected" id="IdRaceSelected"   value= '<?php echo $IdRace ?>'/>
	<input type="hidden" name="NomCat" id="NomCat" />
	<input type="hidden" name="OnLine" id="OnLine" />
	<input type="hidden" name="Option" id="Option" />
	<input type="hidden" name="Find" id="Find" />
	<input type="hidden" name="email" id="email" />
	<input type="hidden"  id="NomParcours" name="NomParcours" />
	<input type="hidden"  id="NomDepart" name="NomDepart" />

<!-- Tableau information du coureurs à inscrire !-->
<div id="InformationsCoureurs">
	<h3> Formulaire d'inscription sur place : <? echo  $NOM_COURSE .$ANNEE_COURSE ?>
	</h3>		
		<table width="100%">
			<tr style="background:#C0C0C0;padding:20px;">

				<td style="padding: 10px;padding-left: 20px;">Nom:</td><td id="td_nom" style="padding:5px; Background:lightblue;"><input type="text" name="nom" id="nom" /> </td>
			</tr>
			<tr style="background:#C0C0C0;padding:20px;">

				<td style="padding: 10px;padding-left: 20px;">Prénom:</td><td id="td_nom" style="padding:5px; Background:lightblue;"><input type="text" name="prenom" id="prenom" /></td>
			</tr>
			<tr style="height: 10px;"> 
				<td></td><td></td>
			</tr>
			<tr style="background:#C0C0C0;">
				<td style="padding: 10px;padding-left: 20px;">Année de Naissance:</td><td id="td_date"  style="padding:5px; Background:lightblue;">	
				<input type="text" name="date" id="date" placeholder="ex. 1988"
       inputmode="numeric" maxlength="4" style="width:100px;"
       onchange="liste_depart(this.form,true);">
				</td>
			</tr>
			<tr style="height: 10px;"> 
				<td></td><td></td>
			</tr>
            <tr>
				<!-- Emplacement des coureurs trouvé -->
                <Td colspan="2" id="TableForRunnerFind">
                </td>
            </tr>
			<tr style="background:#C0C0C0;">
				<td style="padding: 10px;padding-left: 20px;">
					Genre * :
					
					<input type="hidden" name="sexe" id="sexe"  onchange ="liste_depart(this.form,false);"  />
				</td>
				<td>
					<button  id= "SexeHomme" type="button" style=" font-size :24px"  onclick="SelectSexe(true)">
						<i class='fa fa-male' ></i>
					</button>

					<button  id= "SexeDame" type="button" style="color : #DB02EB; font-size :24px"  onclick="SelectSexe(false)">
						<i class='fa fa-female' ></i>	
					</button>
				</td>
            </tr>
			<tr style="height: 10px;"> 
				<td></td><td></td>
			</tr>

			<tr style="background:#C0C0C0;">
			<td style="padding:10px; padding-left:20px;">Adresse :</td>
			<td id="td_adresse" style="padding:5px; background:lightblue;">
				<input type="hidden" name="adresse" id="adresse" value="">
				<div class="ligne-npa">
				<input type="text" name="zip"   id="zip"   placeholder="NPA" inputmode="numeric">
				<input type="text" name="ville" id="ville" placeholder="Localité">
				<input type="text" name="pays"  id="pays"  placeholder="Pays">
				</div>
			</td>
</tr>
			<tr style="height: 10px;"> 
				<td></td><td></td>
			</tr>
			<tr>
					<!-- Emplacement des localité  trouvé  avec le npa-->
				 <td colspan="2">
    <div class="btn-group" id="TableLocaliteFind"></div>
  </td>
			</tr>


			<tr style="background:#C0C0C0;">
				<td style="padding: 10px;padding-left: 20px;">Club :</td><td id="td_club"  style="padding:5px; Background:lightblue;">	
					<input type="text" name="club" id="club"/>
				</td>
			</tr>
			<tr style="background:#C0C0C0;">
				<td style="padding: 10px;padding-left: 20px;">Email :</td><td id="td_email"  style="padding:5px; Background:lightblue;">	
						 <input style="width:200px;" type="text" name="email1" id="email1" /><b style="font-size:36px;"> @ </b><input type="text" name="email2" id="email2" style="width:200px;"/></td></td>
		
				</td>

			</tr>
			<tr style="height: 10px;"> 
				<td></td><td></td>
			</tr>

			<tr style="background:#C0C0C0;">
			</tr>
			<tr style="height: 10px;"> 
				<td></td><td></td>
			</tr>
			<tr>
				<!-- Emplacement des départs trouvé -->
                <td colspan="3"> 
					<div  class="btn-group" id="TableDepartForRunner" >
					</div>

				</td>
               
            </tr>
		</table>
		<tr >

		<Table 	id="HaveAChoiceCategorie" style="visibility:hidden; display:none;width:100%; margin-top: 20px;">
			<tr style="padding: 20px; background :#C0C0C0; width:100%">
				<td  >
					<table id="TableEquipe" style="visibility:hidden; display:none;Width : 100%;">
						<tr style="Width : 100%;">
							<td  >
								<a> Challenge Cinemont équipe/Duo mixte </a>
							</td>
							<td>
								<table id="noneEquipe">
									<tr>
										<td style ="width:50px;">
											<input  type="radio" name="Equipe" style="height:30px;font-size:130%;" Checked="true" value="0"  > 
										</td>
										<td  style ="width:300px;">
											<label for="noneEquipe" style ="width:300px;">Je ne fais pas partie d'aucune équipe /Duo </label>
										</td>
									</tr>
								</table>
								<table id="RowEquipe" style="visibility:hidden; display:none;">		
									<tr>
										<td style ="width:50px;">
											<input  type="radio" name="Equipe"  style=" height:30px;font-size:130%;" value="1" >
										</td>
										<td style ="width:300px;">
											<label style ="width:300px;" for="RowEquipe"> Je fait partie d'une équipe </label>
										</td>
									</tr>
								</table>
								<table id="RowDuo" style="visibility:hidden; display:none;">
									<tr>
										<td style ="width:50px;">
											<input  type="radio" name="Equipe"  style="  height:30px;font-size:130%;" value="2"  >
										</td>
										<td style ="width:300px;">
											<label  for="RowDuo">Je cours en DUO Mixte</label>
										</td>
									</tr>
								</table>
									<table id="RowEntreprise" style="visibility:hidden; display:none;">
									<tr>
										<td style ="width:50px;">
											<input  type="radio" name="Equipe"  style="  height:30px;font-size:130%;" value="3"  >
										</td>
										<td style ="width:300px;">
											<label  for="RowEntreprise">Je cours en Entreprise</label>
										</td>
									</tr>
								</table>
							</td>
						</tr>
					</table>
				</td>
			</tr>
		</table>	
		<table id="lblNomEquipe" style="visibility:hidden; display:none; width:100%; margin-top: 20px;">
			<tr style="padding: 20px; background :#C0C0C0; width:100%">
				<td style="width: 40%;">
					Nom Equipe:
				</td>
				<td>
					 <input type="text" name="NomEquipe" id="NomEquipe" tabindex="201"    />
				</td>
			</tr>
		</table>
		<!---------- CHOIC TARIFS _______________-->
		<table 	style="width:100%;margin-top: 20px;display:none;" id="lblNbrEtape">
			<tr style="background:#C0C0C0;padding:20px;" >
				<td style="width: 40%;padding: 10px;padding-left: 20px;">
					Nombre étapes*:
				</td> 
				<td>
					<input type="text"  style="width: 90%;" name="NbrEtape" id="NbrEtape" tabindex="410" ></input>
				</td>
			</tr>
		</table>
		<div id="Paradisc1" style="visibility:hidden; display:none" >	
            <h2 id="disc1" > </h2>
            <p  id="lblNomDisc1" ><label for="NomDisc1" >Nom *:</label> <input type="text" name="NomDisc1" id="NomDisc1" tabindex="202"   /></p>
            <p  id="lblPrenomDisc1"><label for="PrenomDisc1">Prénom *:</label>  <input type="text" name="PrenomDisc1" id="PrenomDisc1" tabindex="203"/></p>
            <p  id="lblSexeDisc1" ><label for="SexeDisc1">Sexe *:</label> 
            <select id="SexeDisc1"   name="SexeDisc1"  tabindex="204">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>
            </p>
        </div>

        <div id="Paradisc2" style="visibility:hidden; display:none" >	
            <h2 id="disc2" > </h2>
            <p  id="lblNomDisc2"><label for="NomDisc2" >Nom *:</label> <input type="text" name="NomDisc2" id="NomDisc2" tabindex="204"   /></p>
            <p  id="lblPrenomDisc2" ><label for="PrenomDisc2">Prénom *:</label>  <input type="text" name="PrenomDisc2" id="PrenomDisc2" tabindex="210"/></p>
            <p  id="lblSexeDisc2" ><label for="SexeDisc2">Sexe *:</label> 
            <select id="SexeDisc2"   name="SexeDisc2"  tabindex="214">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>
            </p>
        </div>

        <div id="Paradisc3" style="visibility:hidden; display:none" >	
            <h2 id="disc3" > </h2>		
            <p id="lblNomDisc3" ><label for="NomDisc3"  >Nom *:</label> <input type="text" name="NomDisc3" id="NomDisc3" tabindex="305"   /></p>
            <p id="lblPrenomDisc3" ><label for="PrenomDisc3" >Prénom *:</label>  <input type="text" name="PrenomDisc3" id="PrenomDisc3" tabindex="310"/></p>
            <p  id="lblSexeDisc3"><label for="SexeDisc3">Sexe *:</label> 
            <select id="SexeDisc3"  name="SexeDisc3"  tabindex="314">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>
            </p>
        </div>

        <div id="Paradisc4" style="visibility:hidden; display:none" >	
            <h2 id="disc4" > </h2>		
            <p id="lblNomDisc4"><label for="NomDisc4"  >Nom *:</label> <input type="text" name="NomDisc4" id="NomDisc4" tabindex="315"   /></p>
            <p id="lblPrenomDisc4" ><label for="PrenomDisc4" >Prénom *:</label>  <input type="text" name="PrenomDisc4" id="PrenomDisc4" tabindex="320"/></p>		
            <p  id="lblSexeDisc4" ><label for="SexeDisc4">Sexe *:</label> 
            <select id="SexeDisc4"   name="SexeDisc4"  tabindex="324">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>
            </p>
        </div>

        <div id="Paradisc5" style="visibility:hidden; display:none" >	
            <h2 id="disc5"> </h2>		
            <p id="lblNomDisc5" ><label for="NomDisc5"  >Nom *:</label> <input type="text" name="NomDisc5" id="NomDisc5" tabindex="325"   /></p>
            <p id="lblPrenomDisc5" ><label for="PrenomDisc5" >Prénom *:</label>  <input type="text" name="PrenomDisc5" id="PrenomDisc5" tabindex="330"/></p>		
            <p  id="lblSexeDisc5"><label for="SexeDisc5">Sexe *:</label> 
            <select id="SexeDisc5"   name="SexeDisc5"  tabindex="334">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>
            </p>
        </div>
  
        <div id="Paradisc6" style="visibility:hidden; display:none" >	
            <h2 id="disc6" > </h2>		
            <p id="lblNomDisc6"><label for="NomDisc6"  >Nom *:</label> <input type="text" name="NomDisc6" id="NomDisc6" tabindex="335"   /></p>
            <p id="lblPrenomDisc6" ><label for="PrenomDisc6" >Prénom *:</label>  <input type="text" name="PrenomDisc6" id="PrenomDisc6" tabindex="340"/></p>	
            <p  id="lblSexeDisc6" ><label for="SexeDisc6">Sexe *:</label> 
            <select id="SexeDisc6"   name="SexeDisc6"  tabindex="344">
                <option style="padding : 10px" value= "">Selectionner</option>	
                <option style="padding : 10px" value= "D">Dame</option>
                <option style="padding : 10px" value= "H">Homme</option>	
            </select>
            </p>
        </div>

		<div id="ParaRemarques" style="visibility:hidden; display:none" >	
            <p id="lblRemarques"><label for="NomRemarques"  >Nom et prénom des équipiers supplémentaire *:</label> <input type="textarea" name="Remarques" id="Remarques" tabindex="336"   /></p>
		</div>
</form>


	
	<center>
	<table style="width:80%">
		<tr>
			<td>
				<input type="button" style="visibility:hidden;height:40px;font-size:160%;"  id="ButtonSendFormulaire"   class="ButtonResultat"  value="Valider mon inscription" onclick="check()" style= " width: 100px; height: 50px";>  </br>
			</td>
		</tr>
	</table>

		<!----------Information Delete coureur _______________-->
		<table 	style="width:100%;visibility:hidden; display:none; margin-top: 20px;" id="lblInfoDeleteCoureur">
		<tr>
			<td>
			<input type="button" style="height:40px;font-size:160%;"  id="ButtonConfirmDeleteFormulaire"   class="ButtonResultat"  value="Confirmer vous la Supression du coureur" onclick="funDeleteCoureur()" style= " width: 100px; height: 50px";>  </br>
				</td>
		</tr>
	</table>
	</center>
	<div id="HaveAChoiceTarif"style="display:none">

</div>
<p id="lblInformation" style="display:none;"></p>
 <div style="display :none;" ><label for="nom">Prix:</label> <input type="text" name="PrixDepart" id="PrixDepart" tabindex="510"  readonly  />CHF
	</div>

</div>
<center>
<script>

	// Chargement page , inscription au evenement pour chagnement text
	inputNom = document.getElementById("nom");
	inputNom.addEventListener("input", SearchDatabase);

	inputPrenom = document.getElementById("prenom");
	inputPrenom.addEventListener("input", SearchDatabase);

	inputLocalite = document.getElementById("zip");
	inputLocalite.addEventListener("change", SearchLocalite);

	var inputSexe = document.getElementById("sexe");
	var inputDame = document.getElementById("SexeDame");
	
	inputDame.classList.add("ButtonResultat");
	var inputHomme = document.getElementById("SexeHomme");
	inputHomme.classList.add("ButtonResultat");
	
	

	// évenement ajout colonne dans tableau
function SelectSexe(Sexe)
{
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
// Recherche des localité disponible avec la base de donnée avec npa 	
function SearchLocalite(e){

	console.log("fonction search localité");
	FormValue = document.getElementById("FormulaireCoureur");
	FormValue.method="get" ;
	FormValue.action="/../../../actions/action-search-locality.php"

	TableLoc = document.getElementById("TableLocaliteFind");
	TableLoc.innerHTML = ""

	if ( document.getElementById("zip").value.length == 4)
	{
		document.getElementById("pays").value = "Suisse";
	}

	$('FormulaireCoureur').request({
			onComplete: function(transport){
				console.log(transport);
				 val =transport.responseText.evalJSON();

		
			 if (val.length == 1)
			{
				ville = document.getElementById("ville");
				ville.value = val[0].Localite;
			}
			 else
			{
					for (var j = 0; j < val.length && j < 5; j++) {
				var Localite = val[j];

				// La première localité est proposée par défaut
				if (j == 0) {
					document.getElementById("ville").value = Localite.Localite;
				}

				var bouton = document.createElement("button");
				bouton.type = "button";                          // sinon le formulaire est envoyé
				bouton.classList.add("ButtonResultat");
				if (j == 0) bouton.classList.add("ButtonResultatSelected"); // la 1re est déjà sélectionnée
				bouton.dataset.localite = Localite.Localite;     // le nom est stocké directement sur le bouton
				bouton.innerHTML = "<b>" + Localite.Localite + "</b>";

				bouton.addEventListener("click", function () {
					document.querySelectorAll("#TableLocaliteFind .ButtonResultat")
							.forEach(function (b) { b.classList.remove("ButtonResultatSelected"); });
					this.classList.add("ButtonResultatSelected");
					document.getElementById("ville").value = this.dataset.localite;
					if ( document.getElementById("zip").value.length == 4)
					{
						document.getElementById("pays").value = "Suisse";
					}

				});

				TableLoc.append(bouton);
				}
			}
			
		}
});
}
// Recherche coureur disponible sur base de donnée listePersonnes
function SearchDatabase(e) {

	console.log("function Search database");
	var zone = document.getElementById("TableForRunnerFind");
	zone.innerHTML = "";

	var groupe = document.createElement("div");
	groupe.classList.add("btn-group");          // ou un div simple si vous n'avez pas .btn-group
	zone.append(groupe);
	
	FormValue = document.getElementById("FormulaireCoureur");
	FormValue.action="/../../../actions/action-search-racer.php"

	$('FormulaireCoureur').request({
			onComplete: function(transport){
				console.log(transport);
				 val =transport.responseText.evalJSON();
				 console.log(val);
		        for (var j = 0; j < val.length && j < 5;j++) 
				{
					var Coureur = val[j];
					var bouton = document.createElement("button");
					bouton.type = "button";                       // important : sinon il soumet le formulaire
					bouton.classList.add("ButtonResultat");
					bouton.classList.add(Coureur.sexe == "D" ? "coureur-dame" : "coureur-homme");
					bouton.dataset.value = j;
					bouton.innerHTML =
					"<b>" + Coureur.Nom + " " + Coureur.Prenom + "</b>" +
					"<small> " + Coureur.DateNaissance + " · " + Coureur.localite + "</small>";

					bouton.addEventListener("click", function () {
					// 1. Retirer la sélection de tous les boutons coureurs
					document.querySelectorAll("#TableForRunnerFind .ButtonResultat")
							.forEach(function (b) { b.classList.remove("ButtonResultatSelected"); });

					// 2. Marquer le bouton cliqué
					this.classList.add("ButtonResultatSelected");

					// 3. Remplir le formulaire
					SelectCoureur(this.dataset.value);
					});
					groupe.append(bouton);
				}		
			
			}
});
}

// Sélection coureur depuis base de donnée de liste de personne
function SelectCoureur(e) {
	var Coureur = new Object();
	Coureur = val[e];
	document.getElementById("nom").value = Coureur.Nom;
	document.getElementById("prenom").value = Coureur.Prenom;
	document.getElementById("date").value = Coureur.DateNaissance;
	document.getElementById("adresse").value = Coureur.adresse;

	arCoureurEmail =Coureur.mail.split("@");
	document.getElementById("email1").value =arCoureurEmail[0];
	if (arCoureurEmail.length > 1)
	{
		document.getElementById("email2").value =arCoureurEmail[1] ;	
	}
	document.getElementById("zip").value = Coureur.npa ;
	if ( document.getElementById("zip").value.length == 4)
	{
		document.getElementById("pays").value = "Suisse";
	}

	document.getElementById("ville").value = Coureur.localite ;
	document.getElementById("club").value = Coureur.club ;
	if (Coureur.sexe == "D")
	{
		SelectSexe(false);
	}
	else
	{
		SelectSexe(true)
	}
	ListeDepartNoForm();
}

//  Sélection des localité disponible avec la base de donnée avec npa 	
function SelectLocalite(e) {

	var Coureur = new Object();
		Coureur = val[e];
		document.getElementById("ville").value = Coureur.Localite;

}

function choiceOption(f)
{
	var e = document.getElementById("nbrEtapeInsc");
	e.setAttribute("style","background-color:#FFFFFF");

	var tabOption =  e.options[e.selectedIndex].value.split(';');
	document.getElementById("Option").value = tabOption[0];
	document.getElementById("PrixDepart").value = tabOption[1];
	document.getElementById("OnLine").value = tabOption[2];
	document.getElementById("lblTShirt").style.display = "none" ;
	document.getElementById("lblInfoTShirt").style.display = "none" ;
	document.getElementById("lblTShirt").style.visibility = "hidden" ;

	document.getElementById("lblTShirt2").style.display = "none" ;
	document.getElementById("lblTShirt2").style.visibility = "hidden" ;
	document.getElementById("lblTShirt3").style.display = "none" ;
	document.getElementById("lblTShirt3").style.visibility = "hidden" ;
	document.getElementById("lblTShirt4").style.display = "none" ;
	document.getElementById("lblTShirt4").style.visibility = "hidden" ;

		
	document.getElementById("HaveAChoiceTarif").style.display = "block" ;
	document.getElementById("formCode").style.visibility = "visible" ;
	document.getElementById("NomCode").value = document.getElementById("nom").value ;
	document.getElementById("PrenomCode").value = document.getElementById("prenom").value ;
	console.log(tabOption);
	if ( tabOption[0].indexOf("étape")>1)
	{
		document.getElementById("NbrEtapeCode").value = tabOption[0].substring(0,1); ;
		NombreEtapeTotalChoisie = tabOption[0].substring(0,1); 
	}
	else
	{
		document.getElementById("NbrEtapeCode").value = "1" ;
	}
	
	document.getElementById("PrixInscription").value = tabOption[1] ;
	console.log("log" + tabOption[3]);
	if ( parseInt(tabOption[3])> 0)
	{
		document.getElementById("lblInfoTShirt").style.display = "block" ;
		document.getElementById("lblTShirt").style.display = "block" ;
		document.getElementById("lblTShirt").style.visibility = "visible" ;
	}
	if ( parseInt(tabOption[3])> 1)
	{
		document.getElementById("lblTShirt2").style.display = "block" ;
		document.getElementById("lblTShirt2").style.visibility = "visible" ;
	}
	if ( parseInt(tabOption[3])> 2)
	{
		document.getElementById("lblTShirt3").style.display = "block" ;
		document.getElementById("lblTShirt3").style.visibility = "visible" ;
	}
	if ( parseInt(tabOption[3])> 3)
	{
		document.getElementById("lblTShirt4").style.display = "block" ;
		document.getElementById("lblTShirt4").style.visibility = "visible" ;
	}
	if ( parseInt(tabOption[3])> 4)
	{
		document.getElementById("lblTShirt5").style.display = "block" ;
		document.getElementById("lblTShirt5").style.visibility = "visible" ;
	}
	if ( parseInt(tabOption[3])> 5)
	{
		document.getElementById("lblTShirt6").style.display = "block" ;
		document.getElementById("lblTShirt6").style.visibility = "visible" ;
	}


}
// Fonction de vérification que c'est un e-mail
function isMail(txtMail)
{
	var regMail=new RegExp("^[0-9a-z._-]+@{1}[0-9a-z. -]{2,}[.]{1}[a-z]{2,5}$", "i");
	return regMail.test(txtMail);
}

// SI l'on a choisie la même adresse dans la page 2 
function funSameAdresseWithLastID()
{
	
	FormValue = document.getElementById("FormulaireLastID");
	FormValue.action="/actions/action-find-register-racer-with-id.php"
	$('FormulaireLastID').request({
		onComplete: function(transport){
			val =transport.responseText.evalJSON();
			
			if (val.length==1)
			{
				console.log(val[0]);
				LastCoureur = val[0];
				f1 =  document.getElementById("FormulaireCoureur");
	
				f1.email.value = 	LastCoureur.mail ;
				f1.zip.value = LastCoureur.npa;
				f1.adresse.value = LastCoureur.adresse;
				f1.ville.value = LastCoureur.localite;
			}
			else
			{
				console.log("not find adresse id")
			}
			
		}
	});
}


// Si on a sélecter la même adresse que l'ancien coureur 
</script>
<?
 if (isset($_GET["LastAdresseID"]) && $_GET["LastAdresseID"] > 0)
 {
	?>
		<script>
		document.getElementById("IDCoureur").value = <?= json_encode($_GET['LastAdresseID'] ?? '') ?>;
		console.log("function same adresse")			
		funSameAdresseWithLastID();
		</script>
	<?
 }

?>
<script>
	// Affiche un message d'erreur dans lblInformation et met en évidence le champ concerné
function afficherErreur(message, champ) {
  var lblinfo = document.getElementById("lblInformation");
  lblinfo.textContent = message;
  lblinfo.style.visibility = "visible";
  lblinfo.style.display = "block";

  if (champ) {
    champ.style.background = "#fa8a8a";
    // Les champs cachés (sexe, départ) ne peuvent pas recevoir le focus
    if (champ.type != "hidden") champ.focus();
    champ.scrollIntoView({ behavior: "smooth", block: "center" });
  }
  return false;
}

// Cache le message
function cacherErreur() {
  var lblinfo = document.getElementById("lblInformation");
  lblinfo.textContent = "";
  lblinfo.style.visibility = "hidden";
  lblinfo.style.display = "none";
}
// Contrôle que le formulaire est remplie correctement
function check() 
{
	var coureur =  new Object();
    f1 =  document.getElementById("FormulaireCoureur");
	 // Remettre tous les champs en blanc avant de vérifier
  [f1.nom, f1.prenom, f1.date, f1.zip, f1.ville].forEach(function (c) { c.style.background = "white"; });

	
  if (f1.nom.value.trim().length < 2)
    return afficherErreur("Merci d'indiquer votre nom.", f1.nom);

  if (f1.prenom.value.trim().length < 2)
    return afficherErreur("Merci d'indiquer votre prénom.", f1.prenom);

  if (f1.date.value.length != 4)
    return afficherErreur("Merci d'indiquer votre année de naissance (ex : 1988).", f1.date);

  if (f1.sexe.value.length < 1)
    return afficherErreur("Merci de sélectionner votre genre.", document.getElementById("SexeHomme"));

  if (f1.zip.value.trim().length < 4)
    return afficherErreur("Merci d'indiquer votre NPA.", f1.zip);

  if (f1.ville.value.trim().length < 2)
    return afficherErreur("Merci d'indiquer votre localité.", f1.ville);

  if (f1.NomDepart.value.length < 1 || f1.NomParcours.value.length < 1)
    return afficherErreur("Merci de choisir votre parcours.", document.getElementById("TableDepartForRunner"));

  AddInscriptionOrModify();

}

// Ajout inscriptiuon ou modifie inscription existante
function AddInscriptionOrModify()
{
	var FormCoureur =document.getElementById("FormulaireCoureur");
	FormCoureur.action="/actions/action-register-add.php";
	if (document.getElementById("email1").value.length > 1)
	{
		document.getElementById("email").value =document.getElementById("email1").value + "@"+document.getElementById("email2").value;
	}
	FormCoureur.method="post" ;
	FormCoureur.submit();
}

// Selon coordonnée du corueur départ disponible sans vérificatino que le champs sexe est bien remplie
function  ListeDepartNoForm()
{
	liste_depart(document.getElementById("FormulaireCoureur"), false);
}

// Sélection départ dans le formulaire
function  SelectDepart(evt)
{	

	var ButtonParcours = document.getElementsByName("buttonParcours");
for (var i = 0; i < ButtonParcours.length; i++) {
  ButtonParcours[i].classList.remove("ButtonResultatSelected");
    ButtonParcours[i].classList.add("ButtonResultat");
}
document.getElementById(evt).classList.add("ButtonResultatSelected");
	

	document.getElementById(evt).classList.remove("ButtonResultat");
	document.getElementById(evt).classList.add("ButtonResultatSelected");
	
	document.getElementById("HaveAChoiceCategorie").style.display="table";
	document.getElementById("NomDepart").style.backgroundColor="#FFFFFF";
	

	var tabOption = evt.split(';');
	var ParcoursObj = ArrayParcours[tabOption[6] ];
	var DepartObj = ParcoursObj.ArrayDepart[tabOption[0]];
		

		document.getElementById("NomDepart").value = tabOption[2] ;
		document.getElementById("NomParcours").value = tabOption[5] ;
		document.getElementById("NomCat").value = tabOption[3] ;
		document.getElementById("NumCat").value = tabOption[4] ;	
		
		//********* initialisatino des champs **********************/
		document.getElementById("lblNomEquipe").style.display = "none" ;
		document.getElementById("Paradisc1").style.display = "none" ;
		document.getElementById("Paradisc2").style.display = "none" ;
		document.getElementById("Paradisc3").style.display = "none";
		document.getElementById("Paradisc4").style.display = "none" ;
		document.getElementById("Paradisc5").style.display = "none" ;
		document.getElementById("Paradisc6").style.display = "none" ;
		document.getElementById("ParaRemarques").style.display = "none" ;

		document.getElementById("lblNomEquipe").style.visibility = "hidden" ;
		document.getElementById("Paradisc1").style.visibility = "hidden" ;
		document.getElementById("Paradisc2").style.visibility = "hidden" ;
		document.getElementById("Paradisc3").style.visibility = "hidden" ;
		document.getElementById("Paradisc4").style.visibility = "hidden" ;
		document.getElementById("Paradisc5").style.visibility = "hidden" ;
		document.getElementById("Paradisc6").style.visibility = "hidden" ;
		document.getElementById("ParaRemarques").style.display = "none" ;

		document.getElementById("TableEquipe").style.visibility = "hidden" ;
		document.getElementById("TableEquipe").style.display  = "none" ;
			
		document.getElementById("RowDuo").style.visibility = "hidden" ;
		document.getElementById("RowDuo").style.display  = "none" ;

				document.getElementById("RowEntreprise").style.visibility = "hidden" ;
		document.getElementById("RowEntreprise").style.display  = "none" ;

		document.getElementById("RowEquipe").style.visibility = "hidden" ;
		document.getElementById("RowEquipe").style.display  = "none" ;							

		xEquipe = false;

		var CatOBj = DepartObj.info.ListCategorie.ListItem[tabOption[1]];

		// Si on peut s'inscrire par équipe dans la catégorie
		if ((CatOBj.Equipe != null && CatOBj.Equipe.Value == true) || (CatOBj.Relais != null && CatOBj.Relais.Value == true))
		{
		
			document.getElementById("lblNomEquipe").style.visibility = "visible" ;
			document.getElementById("lblNomEquipe").style.display  = "table" ;
			// Pour course DUO
	/*		if (f.NomParcours.value == "TEAM")
			{
				document.getElementById("ParaRemarques").style.visibility = "visible";
				document.getElementById("ParaRemarques").style.display  = "table" ;
			}*/

	
		// Si la catégorie est en relais
			document.getElementById("lblNomEquipe").style.visibility = "visible" ;
			document.getElementById("lblNomEquipe").style.display  = "table" ;
			xEquipe = true; // Utile pour nombre de t-shirt spécial Jura défi
		}
		// Tableau qui regroupe toute les  discipline des étapes
		var ArrayDiscipline = [];
		console.log("Etape");
		console.log(DepartObj.ArrayEtape);
		if ( DepartObj.ArrayEtape.length > 1)
		{
			document.getElementById("lblNbrEtape").style.display  = "table" ;	
		}
		else
		{
			document.getElementById("lblNbrEtape").style.display  = "none" ;	
		}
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
		for(var iDiscipline=0; iDiscipline < ArrayDiscipline.length ; ++iDiscipline) 
		{
			Disc = new Object();
			Disc =	ArrayDiscipline[iDiscipline];

			switch(iDiscipline) 
			{
				case 0:
				if (ArrayDiscipline.length > 1)
				{
					document.getElementById("Paradisc1").style.visibility = "visible" ;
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
				break;
			}
		}
		// Si Duo ou équipe // BCJ Challenge
		if (DepartObj.info.NombrePersonneMaxDuo._Value > 1 || DepartObj.info.NombrePersonneMaxEquipe._Value > 1 || (DepartObj.info.NombrePersonneMaxEntreprise != undefined && DepartObj.info.NombrePersonneMaxEntreprise._Value > 1))
		{

			document.getElementById("lblNomEquipe").style.visibility = "visible" ;
			document.getElementById("lblNomEquipe").style.display  = "block" ;	
			document.getElementById("TableEquipe").style.visibility = "visible" ;
			document.getElementById("TableEquipe").style.display  = "block" ;					
			if (DepartObj.info.NombrePersonneMaxDuo._Value > 1)
			{
				document.getElementById("RowDuo").style.visibility = "visible" ;
				document.getElementById("RowDuo").style.display  = "block" ;
			}
			if (DepartObj.info.NombrePersonneMaxEquipe._Value > 1)
			{
				document.getElementById("RowEquipe").style.visibility = "visible" ;
				document.getElementById("RowEquipe").style.display  = "block" ;							
			}
			if (DepartObj.info.NombrePersonneMaxEntreprise != undefined && DepartObj.info.NombrePersonneMaxEntreprise._Value > 1)
					{
						document.getElementById("RowEntreprise").style.visibility = "visible" ;
						document.getElementById("RowEntreprise").style.display  = "block" ;
					}
		}
		// Affichage bouton envoie formulaire
		document.getElementById("ButtonSendFormulaire").style.display  = "block" ;
		document.getElementById("ButtonSendFormulaire").style.visibility = "visible" ;
}


function addValue(Text , Value) 
{
	var sel = document.getElementById("NomParcours");
	sel.options.add( new Option(Text, Value));
 }

	
// Recherche les départ compatible pour la personnne inscrite
function liste_depart(f,CheckSexe) 
{
 	var lblinfo = document.getElementById("lblInformation");

	// Rendre invisible les différents champs lors de l'initialisation 
	document.getElementById("lblNomEquipe").style.display  = "none" ;
	document.getElementById("Paradisc1").style.display  = "none" ;
	document.getElementById("Paradisc2").style.display  = "none" ;
	document.getElementById("Paradisc3").style.display  = "none" ;
	document.getElementById("Paradisc4").style.display  = "none" ;
	document.getElementById("lblNomEquipe").style.visibility = "hidden" ;

	document.getElementById("Paradisc1").style.visibility = "hidden" ;
	document.getElementById("Paradisc2").style.visibility = "hidden" ;
	document.getElementById("Paradisc3").style.visibility = "hidden" ;
	document.getElementById("Paradisc4").style.visibility = "hidden" ;


	var sel = document.getElementById("NomDepart");
	var lbl = document.getElementById("lblDepart");
	var bpSend = document.getElementById("ButtonSendFormulaire");

	var bpPartenaire = document.getElementById("Partenaire");
	var ICounterCat = 0;

	var MemDataSet = "";
	// Obtention année en cours
	var dateNow = new Date().getFullYear();

	// Vérification que le champs de date est dans la plage possible
	if (f.date.value.length==4 && parseInt(f.date.value ) > 1900  && parseInt(f.date.value) <=dateNow) 
	{
        f.date.style.background = "white";
		
		if (f.sexe.value.length > 0 && f.sexe.value == "D" || f.sexe.value == "H")
		{
			sexe = f.sexe.value;
		//	document.getElementById('lblSexe').style.background = "transparent";

			// Tableau depart possible pour ces indication
			var tableDepart = document.getElementById("TableDepartForRunner");
			tableDepart.innerHTML = "";

			// Scan chaque départ
			for(var iParcours=0; iParcours<ArrayParcours.length; ++iParcours) 
			{

				var nbrDepart = ArrayParcours[iParcours].ArrayDepart.length;
				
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

							MemDataSet = iDepart + ";" + iCategorie + ";" + DepartObj.Nom + ";" + Cat.NomCategorie._Value
										+ ";" + Cat.NumCategorie._Value + ";" + ArrayParcours[iParcours].nom + ";" + iParcours;

							var buttonParcours = document.createElement("button");
							buttonParcours.type = "button";
							buttonParcours.name = "buttonParcours";
							buttonParcours.id = MemDataSet;
							buttonParcours.dataset.value = MemDataSet;
							buttonParcours.classList.add("ButtonResultat");
							var nomParcours = ArrayParcours[iParcours].nom.substring(1);
							var nomDepart   = DepartObj.Nom.substring(1);

							// Le départ n'est affiché que s'il est différent du parcours
							var titre = (nomParcours.toLowerCase() != nomDepart.toLowerCase()) ? nomParcours + " – " + nomDepart : nomParcours;

							buttonParcours.innerHTML =
								"<b>" + titre + "</b>"
							+ "<small>" + Cat.NomCategorie._Value + " · " + Cat.debutAnnee._Value + " - " + Cat.finAnnee._Value + "</small>";
				
							buttonParcours.addEventListener("click", function () { SelectDepart(this.dataset.value); });
							tableDepart.append(buttonParcours);
							ICounterCat++;

						}
					}
				}
			}
			
			// SI il existe aucune catégorie
			var lblinfo = document.getElementById("lblInformation"); 
			if (ICounterCat == 0)
			{
				// Valeurs incorect pour ce dÃ©part 
				bpSend.style.visibility = "hidden" ;
				sel.style.visibility = "hidden" ;
				document.getElementById('date').style.backgroundColor="#fa8a8a";
				document.getElementById('NomParcours').style.backgroundColor="#fa8a8a";
				lblinfo.style.visibility = "visible" ;
				lblinfo.style.display  = "block" ;
				lblinfo.textContent= "Aucune catégorie existe sur ce parcours pour cette année de naissance";
				
			// ajoute le noeud texte au nouveau div crÃ©Ã©
			//	Div.value = "Aucune catÃ©gorie existe sur ce parcours pour cette annÃ©e de naissance";
			}
			else if (ICounterCat == 1)
			{
				SelectDepart( MemDataSet);
			}
			else 
			{
				
			
				lblinfo.style.visibility = "hidden" ;
				sel.style.visibility = "visible" ;
				lblinfo.style.display  = "none" ;
				document.getElementById('date').style.backgroundColor="white";
				document.getElementById('NomParcours').style.backgroundColor="white";
				lblinfo.textContent= "Aucune catégorie existe sur ce parcours pour cette année de naissance";
			}
		}
		else if (!CheckSexe)
		{

	
		}
		else
		{
		//	document.getElementById('lblSexe').style.background = "red"
		
				lblinfo.style.visibility = "visible" ;
				lblinfo.style.display  = "block" ;
				lblinfo.textContent= "Aucune catégorie existe sur ce parcours pour cette année de naissance";
		}
	}
	else
	{
		f.date.style.background = "red";
		f.date.focus();
	
	}
}

 </script>

<!---*************************************************
                Liste des parcours de la course
*********************************************************!---->
<script>
	var ArrayParcours = [];
</script>

<?php
// Afficher la liste des Parcours  Dossier dans la course ;
$pathfolder = '../../courses/'.$NOM_COURSE.$ANNEE_COURSE;
// CrÃ©ation de la liste de toutes les Dossier = Parcours 
$files1 = scandir($pathfolder);
// Liste des ficbiers 
foreach ($files1  as $key => $Parcours) 
{ 

    if(is_dir($pathfolder .'/'.$Parcours))
    {
        // Affichage dans la liste des dÃ©part dans le menu 
        if (strlen($Parcours) >2 && $Parcours != "info") 
        {	
            $pathfolderParcours = $pathfolder .'/'.$Parcours;
          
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
            $pathfolderParcours = '../../courses/'.$NOM_COURSE.$ANNEE_COURSE. '/'.$Parcours;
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
   
</div>

</body>
</html>