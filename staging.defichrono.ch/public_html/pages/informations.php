

<?php
	require_once __DIR__ . "/../includes/Header.php";	
	require_once __DIR__ . "/../includes/dataRaceSelected.php";

if (empty($course))
{
	echo '<p>Aucune course sélectionnée.</p></body></html>';
	exit;
}

// Affiche un texte de la base sans jamais exécuter de code ; les retours à la ligne sont gardés
function texteSimple($texte)
{
	return nl2br(htmlspecialchars(preg_replace('~</?br\s*/?>~i', "\n", (string) $texte)));
}

// Dernier jour de la course : celui de la dernière étape s'il y en a plusieurs
function dernierJourCourse($course, $dossierCourse)
{
	$dernierJour = substr($course["Date"], 0, 10);
	if ((int) $course["nbr_etape"] > 1)
	{
		foreach (glob($dossierCourse . '/*/*/Etape*/info.json') ?: [] as $fichier)
		{
			$info = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($fichier)), true);
			$jour = substr($info["Date"]["_Value"] ?? '', 0, 10);
			if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $jour) && $jour > $dernierJour)
			{
				$dernierJour = $jour;
			}
		}
	}
	return $dernierJour;
}

$dossierCourse = '../courses/' . $NOM_COURSE . $ANNEE_COURSE;
$urlCourse     = '../courses/' . rawurlencode($NOM_COURSE . $ANNEE_COURSE);
?>
<link rel="stylesheet" href="/css/informations.css?v=<?= filemtime(__DIR__ . '/../css/informations.css') ?>">
<script src="/js/maps.js?v=2"></script>
<div id="Top1"></div>
        <a href="#Top1" id="GoToTop" class="GoToTop" style ="visibility :hidden ;z-index:3000;" >
    <i class="fa fa-arrow-up" style= "font-size: 50px;margin:2px;"></i>
</a>
<?php
	require_once __DIR__ . "/../includes/menuPages.php"; 
?>

<?php
if ($course["InformationsComingSoon"])
{
?>
</br>
	<p> les informations arrivent bientôt sur cette événement 
	</p>
<?php
}
else
{?>
<?php
/* Bloc bleu avec une icône ; rien n'est affiché si le contenu est vide */
function blocInfo($icone, $contenu)
{
	if (trim(strip_tags($contenu)) !== '')
	{
		echo '<div class="bloc-info"><i class="fa ' . $icone . '"></i><div>' . $contenu . '</div></div>';
	}
}

function lienExterne($adresse, $texte)
{
	return '<a target="_blank" rel="noopener" href="' . htmlspecialchars($adresse) . '">' . htmlspecialchars($texte) . '</a>';
}

// Texte de l'état des inscriptions
ob_start();
?>
		<?php $today = date("Y-m-d H:i:s");  
		if ($course ["InscriptionExtern"] )
		{
			?> Les inscriptions s'effectue sur le site de l'organisateur
		<?php
		}
		else if (date("Y-m-d") > dernierJourCourse($course, $dossierCourse))
		{
			echo 'Course terminée';
		}
		else if ( $today < $course ["DateStartInscription"]  )
		{?>
			les inscriptions pour cette course ne sont pas encore ouverte, elles ouvrent le       <?php echo formatMysqlDate($course ["DateStartInscription"]);

		}
		else if ( $today > $course ["DATE_END_INSCRIPTION"] )
		{
			?> Inscriptions fermées<?php echo empty($course ["NO_INSCRIPTIONS_SUR_PLACE"]) ? ", il est toujours possible de s'inscrire sur place" : "" ?>
		<?php
		}
		else
		{
			$Dateend =  date_parse($course ["DATE_END_INSCRIPTION"]);?> 	
			<b>Inscriptions :</b><br>
			Les inscriptions en ligne sont ouvertes jusqu'au : 
			<?php
				echo formatMysqlDate($course ["DATE_END_INSCRIPTION"],true) ;

			?>

			<?php 

			if (  $course ["NO_INSCRIPTIONS_SUR_PLACE"])
			{
			?>
			Il est impossible de s'inscrire sur place</br>
			<?php
			}
			else
			{
			?>
			Les inscriptions sur place sont aussi possibles mais peuvent entraîner une majoration de prix</br>
			<?php	
			}
			
			if ( strlen($course ["FichierInscription"] ?? "")> 2)
			{
			?><br>
			<?php echo $course ["FichierInscription"]?></br>
			<?php
			}

			if (empty($course ["InscriptionWithPayment"]))
			{ ?>
			<div class="paiement-info" id="Paiement"><b>Paiement :</b>
				Le paiement de votre inscription s'effectue sur place</div>
			<?php
			}
		}
		?>
<?php
$texteInscriptions = ob_get_clean();
?>
<div class="blocs-info">
<?php
// Une course à plusieurs étapes a plusieurs dates et lieux : ils sont affichés étape par étape
if ((int) $course["nbr_etape"] < 2)
{
	blocInfo('fa-calendar', formatMysqlDate($course["Date"]));
	blocInfo('fa-map-marker', implode('<br>', array_filter([
		texteSimple($course["Lieu"]),
		strlen($course["Emplacement"] ?? '') > 1 ? texteSimple($course["Emplacement"]) : ''
	])));
}
blocInfo('fa-users', texteSimple($course["Organisateur"]));
if ($siteCourse !== '')
{
	blocInfo('fa-globe', lienExterne($siteCourse, preg_replace('~^http://(?=www\.)~', '', $siteCourse)));
}
blocInfo('fa-wpforms', $texteInscriptions);
blocInfo('fa-envelope-o', texteSimple($course["Email"] ?? ''));

// Documents PDF de la course
if (file_exists($dossierCourse . '/info/Règlement.pdf'))
{
	blocInfo('fa-shield', lienExterne($urlCourse . '/info/' . rawurlencode('Règlement') . '.pdf', 'Règlement, cliquer ici'));
}
if (file_exists($dossierCourse . '/info/Programme.pdf'))
{
	blocInfo('fa-file-o', lienExterne($urlCourse . '/info/Programme.pdf', 'Programme, cliquer ici'));
}
?>
</div>

<!-- Programme de la journée -->
<div class="titre-section">Programme</div>
<div id="TableProgramme" class="liste-programme"></div>
<?php
if ( strlen($course["Description"] ?? "") > 2)
{ ?>
<div class="titre-section">Description</div>
<div class="bloc-texte">
    <?php echo $course["Description"] ?>
    <?php
    /* Affichage des photos de l'évenement */
    $photos = [];
    if (is_dir($dossierCourse . '/info/Photos'))
    {
        foreach (scandir($dossierCourse . '/info/Photos') as $fichier)
        {
            if (preg_match('/\.(jpe?g|png|gif|webp)$/i', $fichier))
            {
                $photos[] = $urlCourse . '/info/Photos/' . rawurlencode($fichier);
            }
        }
    }
    if ($photos !== [])
    { ?>
    <img id="Photos" src="<?php echo $photos[0] ?>" alt="Photos de la course" style="display:block;margin:16px auto 0;max-width:100%;">
    <script>
    // Fait défiler les photos, toutes les 3 secondes
    (function () {
        const photos = <?php echo json_encode($photos); ?>;
        let index = 0;
        if (photos.length > 1) {
            setInterval(function () {
                index = (index + 1) % photos.length;
                document.getElementById("Photos").src = photos[index];
            }, 3000);
        }
    })();
    </script>
    <?php
    } ?>
</div>

<?php
}
?>

<?php
if ( strlen($course ["Informations"] ?? "") > 1)
{ ?>
  <div class="titre-section">Informations</div>
  <div class="bloc-texte">
	<?php echo $course ["Informations"] ?>
  </div>
	<?php
}
if ( strlen($course ["Video"] ?? "") > 1)
{ 
?>
  <div class="titre-section">Vidéo tutoriel</div>
 <div class="bloc-texte">


<iframe width="75%" height="400"
src="<?php echo 'https://www.youtube.com/embed/'.  htmlspecialchars($course ["Video"])?>">
</iframe>
</div>

<?php
}

?>
<script>
function ajouterCarte(conteneur, id, fichierGPX) {
    const div = document.createElement("div");
    div.id = id;
    div.style.width = "100%";
    conteneur.append(div);
    funReadGPXFile(id, fichierGPX, div);
}
// Affiche un texte des info.json sans jamais exécuter de code
const echapperHtml = (texte) => String(texte ?? "").replace(/[&<>"']/g, (c) => "&#" + c.charCodeAt(0) + ";");
const nettoyerNom = (nom) => (nom ?? "").replace(/^\s*\d+\s+(?=\d)/, "");
</script> 

<!---  ********************************************************
			Affichage de la liste des dossiers  
***************************************************************** --->

 <div  id="TableauResulat">
	<!--- Liste des parcours !---->
	<?php
// Afficher la liste des Parcours  Dossier dans la course ;
$pathfolder = '../courses/'.$NOM_COURSE.$ANNEE_COURSE;
// CrÃ©ation de la liste de toutes les Dossier = Parcours 
$files1 = is_dir($pathfolder) ? scandir($pathfolder) : [];

// Liste des fichier 
foreach ($files1  as $key => $Parcours) 
{ 
	if(is_dir($pathfolder .'/'.$Parcours))
	{
		// Affichage dans la liste des depart dans le menu 
		if (strlen($Parcours) >2 && $Parcours != "info") 
		{	
			//<!--- Liste des Départ du parcours !---->
			// Afficher la liste des Parcours  Dossier dans la course ;
			$pathfolderParcours = $pathfolder .'/'.$Parcours;
		?>	
		<script>
			// Création d'un parcours
			var Parcours= new Object();	
			Parcours.nom=<?php echo json_encode($Parcours); ?>;

			<?php

			// Image du parcours
			$pathFileImageParcours = $pathfolderParcours.'/parcours.jpg';
			if (file_exists($pathFileImageParcours))
			{?>
			
				Parcours.image= <?php echo json_encode($pathFileImageParcours); ?>;
			<?php
			}
			// GPX du parcours
			$pathFileImageParcours = $pathfolderParcours.'/parcours.xml';
			if (file_exists($pathFileImageParcours))
			{?>
			
				Parcours.GPX= <?php echo json_encode($pathFileImageParcours); ?>;
			<?php
			}?>
			Parcours.info =  readJSON(<?php echo json_encode($pathfolderParcours); ?>+"/info.json");
			// Ajout d'un tableau de départ au parcours
			var ArrayDepart = [];
		</script>
		<?php

			// CrÃ©ation de la liste de toutes les Dossier = Depart 
			$filesDepart = scandir($pathfolderParcours);
			foreach ($filesDepart  as $key => $depart) 
			{ 
				$posInfo = strpos($depart, 'info.json');
				$pathfolderDepart = $pathfolderParcours .'/'.$depart;

				if(is_dir($pathfolderDepart) && $posInfo == false )
				{?>
				<script>
			
					</script>
					<?php
					if (strlen($depart) >2)
					{
					?>
						<script>
							console.log(<?php echo json_encode($pathfolderDepart); ?>);
							var ArrayEtape = [];
							var Depart= new Object();
							Depart.Nom = <?php echo json_encode($depart); ?>;
						
						</script>
						<?php
							// Lecture du fichier info.json 	du départ
							$pathFileInfo = $pathfolderDepart.'/info.json';
							if (file_exists($pathFileInfo))
							{?>
								<script>
								Depart.info =  readJSON(<?php echo json_encode($pathFileInfo); ?>);
							//	console.log(Depart.info );
								</script><?php
							}
				
						// CrÃ©ation de la liste de toutes les Dossier = Etape 
						$filesEtape = scandir($pathfolderDepart);

						/***************** Etape ********************/
						$CmptEtape = 1;
						foreach ($filesEtape  as $key => $Etape) 
						{
							$pathFolderEtape = $pathfolderDepart .'/'. $Etape ;
							
							if (strlen($Etape) >2 && is_dir($pathFolderEtape ) && $Etape != "images" && $Etape != "General")
							{
									
								// Lecture du fichier info.txt de l'étape 	
								$pathFileInfoEtape = $pathFolderEtape.'/info.json';
								if (file_exists($pathFileInfoEtape))
								{
									?> <script>
								
								</script>
								<?php
									$pathfileImageEtape = $pathFolderEtape.'/images/Etape.jpg';
									if (file_exists ( $pathfileImageEtape ) == false)
									{
										$pathfileImageEtape = "";
									}
									$pathfileGraphEtape = $pathFolderEtape.'/images/Graph.jpg';
									if (file_exists ( $pathfileGraphEtape ) == false)
									{
										$pathfileGraphEtape = "";
									}
									$pathfileGpxEtape = $pathFolderEtape.'/images/Etape.xml';
									if (file_exists ( $pathfileGpxEtape ) == false)
									{
										$pathfileGpxEtape = "";
									}
									$CmptEtape ++;
									?> <script>
									var Etape = new Object();
									Etape.Graph = <?php echo json_encode($pathfileGraphEtape); ?>;
									Etape.Image = <?php echo json_encode($pathfileImageEtape); ?>;
									Etape.GPX = <?php echo json_encode($pathfileGpxEtape); ?>;
									Etape.Nom = <?php echo json_encode($Etape); ?>;
									Etape.info = readJSON(<?php echo json_encode($pathFileInfoEtape); ?>);
									<?php
									// Disc1.jpg pour la première discipline, Disc2.jpg pour la deuxième...
									$imagesDisc = [];
									for ($numDisc = 1; $numDisc <= 10; $numDisc++)
									{
										$imageDisc = $pathFolderEtape . "/images/Disc" . $numDisc . ".jpg";
										$imagesDisc[] = file_exists($imageDisc) ? $imageDisc : "";
									}
									?>
									var ImagesDisc = <?php echo json_encode($imagesDisc); ?>;
									if (Etape.info && Etape.info.ListDiscipline)
									{
										for (var j = 0; j < Etape.info.ListDiscipline.ListItem.length; j++)
										{
											Etape.info.ListDiscipline.ListItem[j].Image = ImagesDisc[j] || "";
										}
									}
									</script>
									<script>
									if (Etape.info)
									{
										ArrayEtape.push(Etape);
									}
									</script>
									<?php
								}
							}
						}	
						?>
						<script>
							Depart.ArrayEtape = ArrayEtape;
							// Un départ sans étape ou sans info.json n'est pas encore prêt : il n'est pas affiché
							if (Depart.info && ArrayEtape.length > 0)
							{
								ArrayDepart.push(Depart);
							}
						</script><?php					
					}	
		
				}
				
			}?>
			<script>
			Parcours.ArrayDepart =ArrayDepart;
			/********** AJout du parcours au tableau de parcours *********/
			if (Parcours.info)
			{
				ArrayParcours.push(Parcours);
			}
			console.log(Parcours);
			</script><?php
		}
	}
}
?>
<script>
/* ------------------------- Petites fonctions d'affichage ------------------------- */

function creer(balise, classe, texte) {
	const element = document.createElement(balise);
	if (classe) { element.className = classe; }
	if (texte !== undefined) { element.textContent = texte; }
	return element;
}

/** Valeur d'un champ des info.json, ou '' s'il est absent. */
function valeur(champ) {
	return String((champ && champ._Value) ?? '').trim();
}

/** Icône suivie d'un texte. */
function creerDetail(icone, texte) {
	const detail = creer('span');
	if (icone) { detail.append(creer('i', 'fa ' + icone), ' '); }
	detail.append(texte);
	return detail;
}

/** Icône à gauche, nom en gras et détails dessous. */
function creerTitre(icone, nom, details) {
	const titre = creer('div', 'titre-bloc');
	const image = creer('img');
	image.src = '/Icones/' + icone;
	image.alt = '';
	const texte = creer('div');
	titre.details = creer('div', 'details-bloc');
	titre.details.append(...(details || []));
	texte.append(creer('div', 'nom-bloc', nom), titre.details);
	titre.append(image, texte);
	return titre;
}

function creerLienGpx(etape, nom) {
	const lien = creer('a');
	lien.href = etape.GPX;
	lien.download = nom + '.gpx';
	lien.append(creerDetail('fa-download', '.gpx'));
	return lien;
}

function creerIconesSexe(sexe) {
	const icones = creer('span');
	if (sexe !== 'H') { icones.append(creer('i', 'fa fa-female')); }
	if (sexe !== 'D') { icones.append(creer('i', 'fa fa-male')); }
	return icones;
}

function ajouterImage(conteneur, adresse) {
	if (adresse) {
		const image = creer('img', 'image-parcours');
		image.src = adresse;
		image.alt = '';
		conteneur.append(image);
	}
}

function ajouterCarteParcours(conteneur, id, fichierGpx) {
	if (fichierGpx) {
		const carte = creer('div', 'carte-parcours');
		conteneur.append(carte);
		ajouterCarte(carte, id, fichierGpx);
	}
}

function formaterDate(texte) {
	return new Date(texte).toLocaleDateString('fr-FR', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
}

function creerLigne(balise, cellules) {
	const ligne = creer('tr');
	cellules.forEach(function (cellule) {
		const element = creer(balise, cellule.classe);
		element.append(cellule.contenu);
		ligne.append(element);
	});
	return ligne;
}

/* --------------------------------- Catégories --------------------------------- */

// L'année « internet » remplace la vraie année quand elle est renseignée
function anneeDebut(categorie) { return valeur(categorie.debutAnneeInternet) || valeur(categorie.debutAnnee); }
function anneeFin(categorie) { return valeur(categorie.finAnneeInternet) || valeur(categorie.finAnnee); }

/** Sexe (H, D ou mixte) et années de naissance de l'ensemble des catégories. */
function creerResumeCategories(categories) {
	const sexes = new Set(categories.map(function (categorie) { return valeur(categorie.SexeCategorie); }));
	const debuts = categories.map(anneeDebut).sort(function (a, b) { return a - b; });
	const fins = categories.map(anneeFin).sort(function (a, b) { return a - b; });
	const resume = creerIconesSexe(sexes.size === 1 ? [...sexes][0] : '');
	resume.append(' ' + debuts[0] + ' - ' + fins[fins.length - 1]);
	return resume;
}

function creerTableauCategories(categories) {
	const tableau = creer('table', 'tableau-parcours');
	tableau.append(creerLigne('th', [
		{ contenu: 'N°' },
		{ contenu: 'Nom Catégorie' },
		{ contenu: 'Sexe', classe: 'centre' },
		{ contenu: 'Année de naissance', classe: 'centre' }
	]));
	categories.forEach(function (categorie) {
		tableau.append(creerLigne('td', [
			{ contenu: valeur(categorie.NumCategorie) },
			{ contenu: valeur(categorie.NomCategorie) },
			{ contenu: creerIconesSexe(valeur(categorie.SexeCategorie)), classe: 'centre' },
			{ contenu: anneeDebut(categorie) + ' - ' + anneeFin(categorie), classe: 'centre' }
		]));
	});
	return tableau;
}

/* ----------------------------------- Tarifs ----------------------------------- */

/** Tarifs affichables d'une zone (au plus cinq options, comme sur le formulaire). */
function tarifsDeLaZone(zone) {
	const tarifs = zone.ListTarif || [];
	return tarifs.length < 6 ? tarifs.filter(function (tarif) { return tarif && valeur(tarif.NomOption) !== ''; }) : [];
}

function limiteDeLaZone(zone, dateCourte) {
	if (Number(valeur(zone.MaximumInscription)) > 0) {
		return '< ' + valeur(zone.MaximumInscription) + ' athlètes';
	}
	// Un caractère en trop dans la date est ignoré
	const date = new Date(valeur(zone.dateEndZone).replace(/[^\d: -]/g, '').trim().replace(' ', 'T'));
	if (isNaN(date)) { return valeur(zone.dateEndZone); }
	return date.toLocaleString('fr-FR', {
		weekday: dateCourte ? undefined : 'long',
		year: 'numeric', month: dateCourte ? 'short' : 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'
	});
}

function creerTableauTarifs(zones) {
	const avecLimite = zones.some(function (zone) { return valeur(zone.dateEndZone) !== ''; });
	const options = tarifsDeLaZone(zones[0]);
	const nombreTarifs = Math.max(...zones.map(function (zone) { return tarifsDeLaZone(zone).length; }));

	const entetes = [{ contenu: 'Type de paiement' }];
	if (avecLimite) { entetes.push({ contenu: 'Limite zone' }); }
	for (let n = 0; n < nombreTarifs; n++) {
		const nom = nombreTarifs > 1 && options[n] ? valeur(options[n].NomOption) : 'Tarif';
		entetes.push({ contenu: nom, classe: 'prix' });
	}

	// Beaucoup de colonnes : dates courtes et cellules plus serrées pour que tout tienne
	const serre = nombreTarifs > 2;
	const tableau = creer('table', 'tableau-parcours' + (serre ? ' serre' : ''));
	tableau.append(creerLigne('th', entetes));
	zones.forEach(function (zone) {
		const cellules = [{ contenu: valeur(zone.NomZone) }];
		if (avecLimite) { cellules.push({ contenu: valeur(zone.dateEndZone) === '' ? '' : limiteDeLaZone(zone, serre) }); }
		tarifsDeLaZone(zone).forEach(function (tarif) {
			cellules.push({ contenu: valeur(tarif.tarif) + ' CHF', classe: 'prix' });
		});
		while (cellules.length < entetes.length) { cellules.push({ contenu: '' }); }
		tableau.append(creerLigne('td', cellules));
	});
	return tableau;
}

/* ---------------------------------- Programme ---------------------------------- */

ArrayParcours.forEach(function (parcours) {
	parcours.ArrayDepart.forEach(function (depart) {
		const nomParcours = valeur(parcours.info.Nom);
		const nomDepart = valeur(depart.info.Nom);
		const icone = creer('img');
		icone.src = '/Icones/IconeDepartBlanc.png';
		icone.alt = '';
		const ligne = creer('a', 'ligne-programme');
		ligne.href = '#div' + parcours.nom;
		ligne.append(
			icone,
			creerDetail('fa-clock-o', valeur(depart.ArrayEtape[0].info.HeureDepart)),
			creer('span', 'nom-programme', nomParcours === nomDepart ? nomDepart : nomParcours + ' ' + nomDepart),
			creer('i', 'fa fa-info-circle')
		);
		document.getElementById('TableProgramme').append(ligne);
	});
});

/* ----------------------------- Détails des parcours ----------------------------- */

/** Ligne « Etape 1 | date | lieu | heure | gpx » ; les cases vides gardent l'alignement. */
function creerTitreEtape(etape, numero) {
	const info = etape.info;
	const titre = creer('div', 'titre-etape');
	titre.append(
		creer('b', '', 'Etape ' + numero),
		valeur(info.Date) ? creerDetail('fa-calendar-o', formaterDate(valeur(info.Date))) : creer('span'),
		valeur(info.Lieu) ? creerDetail('fa-map-marker', valeur(info.Lieu)) : creer('span'),
		valeur(info.HeureDepart) ? creerDetail('fa-clock-o', valeur(info.HeureDepart)) : creer('span'),
		etape.GPX ? creerLienGpx(etape, etape.Nom) : creer('span')
	);
	return titre;
}

function creerDistances(info) {
	return [valeur(info.Distance), valeur(info.Denivelle)]
		.filter(Boolean)
		.map(function (texte) { return creerDetail('', texte); });
}

const newDiv = creer('div');
newDiv.id = 'Information';

// Après un départ à plusieurs étapes, la date et le lieu sont rappelés dans le titre du parcours suivant (BCJ kids)
let rappelerDate = false;

ArrayParcours.forEach(function (parcours, i) {
	const bloc = creer('div', 'FieldParcours');
	bloc.id = 'div' + parcours.nom;

	const titreParcours = creerTitre('IconeParcoursBlanc.png', valeur(parcours.info.Nom));
	if (ArrayParcours.length > 1) {
		bloc.append(titreParcours);
	}
	ajouterImage(bloc, parcours.image);
	ajouterCarteParcours(bloc, `carte_${i}`, parcours.GPX);

	parcours.ArrayDepart.forEach(function (depart, h) {
		const etapes = depart.ArrayEtape;
		const categories = (depart.info.ListCategorie && depart.info.ListCategorie.ListItem) || [];
		const info = etapes[0].info;
		const details = [];

		if (etapes.length === 1) {
			if (rappelerDate) {
				if (valeur(info.Date)) { titreParcours.details.append(creerDetail('fa-calendar', formaterDate(valeur(info.Date)))); }
				if (valeur(info.Lieu)) { titreParcours.details.append(creerDetail('fa-map-marker', valeur(info.Lieu))); }
			}
			rappelerDate = false;
			if (valeur(info.HeureDepart)) { details.push(creerDetail('fa-clock-o', valeur(info.HeureDepart))); }
			details.push(...creerDistances(info));
		}
		if (categories.length > 0) { details.push(creerResumeCategories(categories)); }
		if (etapes.length === 1 && etapes[0].GPX) { details.push(creerLienGpx(etapes[0], depart.Nom)); }

		const nomDepart = valeur(depart.info.Nom);
		const blocDepart = creer('div', 'bloc-parcours');
		blocDepart.append(creerTitre('IconeDepartBlanc.png', nomDepart === valeur(parcours.info.Nom) ? '' : nomDepart, details));

		etapes.forEach(function (etape, j) {
			if (etapes.length > 1) {
				rappelerDate = true;
				blocDepart.append(creerTitreEtape(etape, j + 1));
				const distances = creerDistances(etape.info);
				if (distances.length > 0) {
					const ligne = creer('div', 'details-bloc infos-etape');
					ligne.append(...distances);
					blocDepart.append(ligne);
				}
			}
			ajouterImage(blocDepart, etape.Image);
			ajouterCarteParcours(blocDepart, `carte_${i}_${h}_${j}`, etape.GPX);
			ajouterImage(blocDepart, etape.Graph);

			const disciplines = (etape.info.ListDiscipline && etape.info.ListDiscipline.ListItem) || [];
			if (disciplines.length > 1) {
				disciplines.forEach(function (discipline, d) {
					if (valeur(discipline.Nom)) {
						blocDepart.append(creer('div', 'titre-discipline', valeur(discipline.Nom)));
						ajouterImage(blocDepart, discipline.Image);
						ajouterCarteParcours(blocDepart, `carte_${i}_${h}_${j}_${d}`, discipline.GPX);
					}
				});
			}
		});

		if (categories.length > 1) {
			blocDepart.append(creerTableauCategories(categories));
		}
		bloc.append(blocDepart);
	});

	const zones = (parcours.info.ListTariffZone && parcours.info.ListTariffZone.ListItem) || [];
	if (zones.length > 0) {
		const blocTarifs = creer('div', 'bloc-parcours');
		blocTarifs.append(creerTitre('IconeMoneyBlanc.png', valeur(parcours.info.Nom)), creerTableauTarifs(zones));
		bloc.append(blocTarifs);
	}
	newDiv.append(bloc);
});

document.body.append(newDiv);
/*** Obtenir position de base des élément */

	for (var i = 0; i < ArrayParcours.length; i++) 
	{
		// Obtenir la position de chaque element 
		var mon_element = document.getElementById("div"+ArrayParcours[i].nom);
		console.log(ArrayParcours[i].nom);
		var positions = mon_element.getBoundingClientRect();
		console.log(positions.top);
		ArrayParcours[i].PositionTop = positions.top-300;
		// selon sa position definir la couleur
		if ( document.documentElement.scrollTop >= positions.top ) {
			mon_element.classList.add("nav-colored");
			mon_element.classList.remove("nav-transparent");
		} 
		else {
			mon_element.classList.add("nav-transparent");
			mon_element.classList.remove("nav-colored");
		}
	}
</script>
</div>
							
</div>

 <?php 
}
 include("../includes/sponsorsPagesInfo.php"); ?> 
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

<script>

var myNav = document.getElementById('Menu1');
window.onscroll = function () { 

	 if (document.body.scrollTop > 50 || document.documentElement.scrollTop > 50) {
   
    document.getElementById("GoToTop").style.visibility = "visible";
  } else {
    document.getElementById("GoToTop").style.visibility = "hidden";
 
  }
 
};

	function copyStylesInline(destinationNode, sourceNode) {
	var containerElements = ["svg","g"];
	for (var cd = 0; cd < destinationNode.childNodes.length; cd++) {
		var child = destinationNode.childNodes[cd];
		if (containerElements.indexOf(child.tagName) != -1) {
				copyStylesInline(child, sourceNode.childNodes[cd]);
				continue;
		}
		var style = sourceNode.childNodes[cd].currentStyle || window.getComputedStyle(sourceNode.childNodes[cd]);
		if (style == "undefined" || style == null) continue;
		for (var st = 0; st < style.length; st++){
				child.style.setProperty(style[st], style.getPropertyValue(style[st]));
		}
	}
	}

	function triggerDownload (imgURI, fileName) {
		var evt = new MouseEvent("click", {
			view: window,
			bubbles: false,
			cancelable: true
	})};
</script>
