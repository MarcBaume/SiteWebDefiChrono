
//1. Définir le type au début de ton fichier JavaScript
/**
 * @typedef {Object} GPXPoint
 * @property {number} lat
 * @property {number} lon
 * @property {number} ele
 * @property {number} distance
 */

/**
 * @typedef {Object} GPXStats
 * @property {number} TotalKM
 * @property {number} TotalDiminution
 * @property {number} TotalELevation
 * @property {number} ElevationMin
 * @property {number} ElevationMax
 * @property {number} latMin
 * @property {number} latMax
 * @property {number} lonMin
 * @property {number} lonMax
 */

/**
 * @typedef {Object} GPXData
 * @property {GPXPoint[]} points
 * @property {GPXStats} stats
 */


var ArrayCoureurs = [];
var ArrayParcours = [];
var ICounterCoureurs = 0;
var TotalDiminution = 0;
var TotalELevation = 0;
var StartElevation = 0;
var ElevationMin = 10000;
var ElevationMax = 0;
var TotalKM = 0;
var Width = 800;//133 screen.width -200; // 1300
var Height = (Width / 100) * 18;
var DecalageStartWidth = 50; // Valeur de décalage du commencement du graphique en horizontal
var DecalageStartHeight = 50; // Valeur de décalage du commencement du graphique en vertical
var indexPassage = 1;
var TextSelected;
var LastPassage = new Object();
// Numéro du passage trouver pour ce point
var IDPassageFind = 0;
var uiCountKM = 0;
var FeneterElevation =0
// Après que le dom est crée on place l'élement carte  
function funReadGPXFileResult(IDSVG, FileName, Etape,Parcours) {

	// Create a connection to the file.
	var Connect = new XMLHttpRequest();
	// Define which file to open and
	// send the request.
	//Connect.open("GET", "test2.xml", false);
	Connect.open("GET", FileName, true);
	Connect.setRequestHeader("Content-Type", "text/xml");

    // Attendre la réponse du serveur
    Connect.onload = function () {

        if (Connect.status >= 200 && Connect.status < 300) {

            // Récupération du document XML
            var TheDocument = Connect.responseXML;

            if (!TheDocument) {
                console.error("Erreur de lecture du fichier GPX");
                return;
            }

            // On récupère la racine du document
            const Customers = TheDocument.documentElement;
            console.log("GPX chargé :", Customers);
            const GPXData = funProcessGPX( Customers);
			// Initialisation des valeurs du parcours
TotalKM = GPXData.stats.TotalKM;
ElevationMin = GPXData.stats.ElevationMin;
ElevationMax = GPXData.stats.ElevationMax;
FeneterElevation = GPXData.stats.FeneterElevation;

console.log("Statistiques utilisées pour le graphique :", {
    TotalKM,
    ElevationMin,
    ElevationMax,
    FeneterElevation
});
			console.log(GPXData);
			FeneterElevation = GPXData.stats.FeneterElevation;
			mapSvgOnlyGraph(IDSVG,Etape,Parcours, GPXData)
        } else {
            console.error(
                "Erreur HTTP : " + Connect.status
            );
        }
    };

    Connect.onerror = function () {
        console.error("Erreur réseau lors du chargement GPX");
    };

    // Lancement de la requête
    Connect.send();

}

// Ajout emplacement svg lors de la création du dom

function funAddSvg(IDSVG) {

	console.log("funAddSvg:"+ IDSVG);
    // Création du conteneur principal
    const divGraph = document.createElement("div");
divGraph.style.width = "100%";
divGraph.style.height = "auto";
divGraph.style.background = "white";
divGraph.style.overflow = "hidden";

    // Dimensions du SVG
    const svgWidth = Width + (DecalageStartWidth * 2);
    const svgHeight = Height + (DecalageStartHeight * 2);

    // Création du SVG
    const GraphiqueSVG = document.createElementNS(
        "http://www.w3.org/2000/svg",
        "svg"
    );

GraphiqueSVG.setAttribute("width", "100%");
GraphiqueSVG.setAttribute("height", svgHeight);
GraphiqueSVG.setAttribute(
    "viewBox",
    `0 0 ${svgWidth} ${svgHeight}`
);

GraphiqueSVG.setAttribute(
    "preserveAspectRatio",
    "xMidYMid meet"
);

GraphiqueSVG.style.display = "block";
GraphiqueSVG.style.width = "100%";
GraphiqueSVG.style.height = "auto";
    GraphiqueSVG.setAttribute("id", IDSVG + "image1");

    // Ajout du SVG dans le conteneur
    divGraph.appendChild(GraphiqueSVG);
	Conteneur = document.getElementById(IDSVG)
    // Ajout du conteneur dans le DOM
    Conteneur.appendChild(divGraph);
	console.log("map svg")
    return GraphiqueSVG;
}

// Après que le dom est crée on place l'élement carte  
function funReadGPXFile(IDSVG, FileName, DivContenaire) {


	// Create a connection to the file.
	var Connect = new XMLHttpRequest();
	// Define which file to open and
	// send the request.
	//Connect.open("GET", "test2.xml", false);
	Connect.open("GET", FileName, true);
	Connect.setRequestHeader("Content-Type", "text/xml");

    // Attendre la réponse du serveur
    Connect.onload = function () {

        if (Connect.status >= 200 && Connect.status < 300)
		{

            // Récupération du document XML
            var TheDocument = Connect.responseXML;

            if (!TheDocument) {
                console.error("Erreur de lecture du fichier GPX");
                return;
            }

            // On récupère la racine du document
            var Customers = TheDocument.documentElement;
            console.log("GPX chargé :", Customers);
            const gpxData = funProcessGPX( Customers);
	 	    console.log("GPX data :", gpxData);
				// Création de la carte
			if (gpxData.points.length > 1) {

				// Valeurs utilisées par les fonctions Transform...
				TotalKM = gpxData.stats.TotalKM;
				ElevationMin = gpxData.stats.ElevationMin;
				ElevationMax = gpxData.stats.ElevationMax;
				FeneterElevation = gpxData.stats.FeneterElevation;
				uiCountKM = 0;

				// Supprimer l'affichage précédent s'il existe
				document.getElementById(IDSVG + "map")?.remove();
				document.getElementById(IDSVG + "graph")?.remove();

				const divMap = document.createElement("div");
				divMap.id = IDSVG + "map";
				divMap.style.height = "400px";   // obligatoire pour Leaflet

				const divGraph = document.createElement("div");
				divGraph.id = IDSVG + "graph";

				// Ajouter à la page AVANT de dessiner
				DivContenaire.append(divMap, divGraph);

				const svg = funAddSvg(divGraph.id);   // crée un vrai <svg>
				funCreateDrawerMap(gpxData, divMap, svg);
			}
			
        } else {
            console.error(
                "Erreur HTTP : " + Connect.status
            );
        }
    };

    Connect.onerror = function () {
        console.error("Erreur réseau lors du chargement GPX");
    };

    // Lancement de la requête
    Connect.send();

}

function DisplayTableDetailRaceGPX(IDSVG, ColimgEtapePara)
{
	
	TableTotal2 = document.createElement('Table');
	TableTotal2.style.width ="100%";
	tr1 = document.createElement('Tr');
	
	td1 = document.createElement('Td');
	td1.style.width = "20%";
	td1.innerHTML = "Total distance : ";
	tr1.append(td1);
	
	td2 = document.createElement('Td');
	td2.style.width = "15%";
	td2.setAttribute("id", IDSVG+"TotalKM");
	tr1.append(td2);
	
	td3 = document.createElement('Td');
	td3.style.width = "20%";
	td3.innerHTML = "Total D+ : ";
	tr1.append(td3);
	
	td4 = document.createElement('Td');
	td4.style.width = "15%";
	td4.setAttribute("id", IDSVG+"ELevationTotal");
	tr1.append(td4);
	
	td5 = document.createElement('Td');
	td5.style.width = "20%";
	td5.innerHTML = "Total D- : ";
	tr1.append(td5);
	
	td6 = document.createElement('Td');
	td6.style.width = "15%";
	td6.setAttribute("id", IDSVG+"DiminutionTotal");
	tr1.append(td6);
	TableTotal2.append(tr1);
	
	tr2 = document.createElement('Tr');
	
	td11 = document.createElement('Td');
	td11.style.width = "20%";
	td11.innerHTML = "altitude Min : ";
	tr2.append(td11);
	
	td12 = document.createElement('Td');
	td12.style.width = "15%";
	td12.setAttribute("id", IDSVG+"ElevationMin");
	tr2.append(td12);
	
	td13 = document.createElement('Td');
	td13.style.width = "20%";
	td13.innerHTML = "altitude Max :";
	tr2.append(td13);
	
	td14 = document.createElement('Td');
	td14.style.width = "15%";
	td14.setAttribute("id", IDSVG+"ElevationMax");
	tr2.append(td14);
	TableTotal2.append(tr2);
	
	//ColimgEtapePara.append(TableTotal2);
	
}

/** FUNCTION DESSINER LA LIGNE DE DISTANCE *************/
function AddLigneVertical(value, GraphiqueSVG) {
console.log("function add vertical" +value);
	var DistancenPxl = TransformDistanceEnPxl(value) + DecalageStartWidth;
	/*** AFFICHAGE TEXT AU DöBUT DE LA LIGNE *****/
	var HeightLine = Height + DecalageStartHeight;
	var newText = document.createElementNS("http://www.w3.org/2000/svg", 'text');
	newText.setAttributeNS(null, "x", (DistancenPxl - 10) + 'px');
	newText.setAttributeNS(null, "y", (HeightLine + 20) + 'px');
	newText.setAttributeNS(null, "font-size", "12");

	var textNode = document.createTextNode(Math.round(value));
	newText.appendChild(textNode);
	GraphiqueSVG.appendChild(newText);

	var maLigne1 = document.createElementNS("http://www.w3.org/2000/svg", 'line');
	maLigne1.setAttribute('x1', DistancenPxl + 'px');
	maLigne1.setAttribute('y1', (HeightLine - 10) + 'px');
	maLigne1.setAttribute('x2', DistancenPxl + 'px');
	maLigne1.setAttribute('y2', (HeightLine + 10) + 'px');
	maLigne1.setAttribute('stroke', '#000000');
	maLigne1.setAttribute("style", "opacity:0.2");
	maLigne1.setAttribute('stroke-width', 1);
	maLigne1.setAttribute('stroke-linecap', 'round');
	GraphiqueSVG.appendChild(maLigne1);
}
/** FUNCTION DESSINER LA LIGNE   ELEVATION D+ *************/
function AddLigneElevation(value, GraphiqueSVG) {
console.log("function add elev");
	var ELevationPxl = TransformElevationEnPxl(value) + DecalageStartHeight;
	/*** AFFICHAGE TEXT AU DöBUT DE LA LIGNE *****/
	var newText = document.createElementNS("http://www.w3.org/2000/svg", 'text');
	newText.setAttributeNS(null, "x", '10px');
	newText.setAttributeNS(null, "y", (ELevationPxl) + 'px');
	newText.setAttributeNS(null, "font-size", "12");

	var textNode = document.createTextNode(Math.round(value));
	newText.appendChild(textNode);
	GraphiqueSVG.appendChild(newText);

	var maLigne1 = document.createElementNS("http://www.w3.org/2000/svg", 'line');

	maLigne1.setAttribute('x1', (DecalageStartWidth - 10) + 'px');
	maLigne1.setAttribute('y1', ELevationPxl + 'px');
	maLigne1.setAttribute('x2', (Width + DecalageStartWidth) + 'px');
	maLigne1.setAttribute('y2', ELevationPxl + 'px');

	maLigne1.setAttribute('stroke', '#000000');
	maLigne1.setAttribute("style", "opacity:0.2");
	maLigne1.setAttribute('stroke-width', 1);

	maLigne1.setAttribute('stroke-linecap', 'round');
	GraphiqueSVG.appendChild(maLigne1);
}

/** FUNCTION DESSINER LA LIGNE DE DISTANCE *************/
function AddLigneVerticalPointDePassage( value, GraphiqueSVG ,Text)
{
	console.log("function add vertical point");
	var DistancenPxl = TransformDistanceEnPxl(value) + DecalageStartWidth;

		/*** AFFICHAGE TEXT AU DöBUT DE LA LIGNE *****/
	var HeightLine = Height + DecalageStartHeight;
	var newText = document.createElementNS("http://www.w3.org/2000/svg",'text');
	newText.setAttributeNS(null,"x", (DistancenPxl-20 ) +'px');     
	newText.setAttributeNS(null,"y", (Height-100) +'px'); 
	newText.setAttributeNS(null,"font-size","12");
	
	var textNode = document.createTextNode(Text);
	newText.appendChild(textNode);
	GraphiqueSVG.appendChild(newText);

	var HeightLine = Height + DecalageStartHeight;
	var maLigne1 = document.createElementNS("http://www.w3.org/2000/svg",'line');
	maLigne1.setAttribute('x1', DistancenPxl + 'px');
	maLigne1.setAttribute('y1', (HeightLine) + 'px');
	maLigne1.setAttribute('x2', DistancenPxl + 'px');
	maLigne1.setAttribute('y2',  (Height -90) +'px');
	maLigne1.setAttribute('stroke','#000000');
	maLigne1.setAttribute("style","opacity:1");
	maLigne1.setAttribute('stroke-width',1);
	maLigne1.setAttribute('stroke-linecap','round');
	GraphiqueSVG.appendChild(maLigne1);

}

function ReadFileCoordonee() {
	var ArrayPassage = [];
	var Table = document.getElementById("TablePointPassage");
	const reader = new FileReader();

	reader.onload = (event) => {
		const file = event.target.result;
		const allLines = file.split(/\r\n|\n/);
		// Reading line by line 
		allLines.map((line) => {


			row = Table.insertRow(0);
			// Insert new cells (<td> elements) at the 1st and 2nd position of the "new" <tr> element:
			var cell1 = row.insertCell(0);
			var cell2 = row.insertCell(1);
			var cell3 = row.insertCell(2);
			// Add some text to the new cells:
			cell1.innerHTML = Linesplit[0];
			cell2.innerHTML = Linesplit[1];
			cell3.innerHTML = Linesplit[2];
			var Passage = new Object();
			var Linesplit = line.split(";");
			Passage.Nom = Linesplit[0];
			Passage.Lat = Linesplit[1];
			Passage.Lon = Linesplit[2];
			ArrayPassage.push(Passage);
		});
	};

	reader.onerror = (evt) => {
		alert(evt.target.error.name);
	};
}
function TransformDistanceEnPxl(Value)
{
	// Valeur = 1%
	Value1PourCent =	TotalKM / 100;
	// Calcule %  du Nombre de km
	ValuePourCent =	( Value ) / Value1PourCent;
	// Grandeur de la fenetre en poucent avec echelle max
	return	ValuePourCent * (Width / 100);
}

function TransformElevationEnPxl (Value)
{
	
	// Si Plus de 50 mètres de dénivellé
	if (FeneterElevation > 50)
	{
	// Valeur = 1%
	Value1PourCent =	FeneterElevation / 100;
	// Calcule %  de l'élévation
	ValuePourCent =	( Value - ElevationMin) / Value1PourCent;

	}
	else
	{
	// Valeur = 1%
	Value1PourCent =	FeneterElevation / 10;
	// Calcule %  de l'élévation
	ValuePourCent =	( Value - ElevationMin) / Value1PourCent;
	}

	// Grandeur de la fenetre max
	return	Height - (ValuePourCent * (Height / 100  ));
}

function DrawElevationGraph(points, svgId) {
console.log("DrawElevationGraph"+ svgId);

    const svg = d3.select("#" + svgId);

    // Nettoyage du graphique précédent
    svg.selectAll("*").remove();

    const margin = {
        top: 30,
        right: 30,
        bottom: 40,
        left: 60
    };

    const width = Width + DecalageStartWidth * 2;
    const height = Height + DecalageStartHeight * 2;

    svg
        .attr("width", width)
        .attr("height", height)
        .attr("viewBox", `0 0 ${width} ${height}`);

    // Echelle horizontale : distance en km
    const xScale = d3.scaleLinear()
        .domain([0, d3.max(points, d => d.KM)])
        .range([margin.left, width - margin.right]);

    // Echelle verticale : altitude en mètres
    const yScale = d3.scaleLinear()
        .domain([
            d3.min(points, d => +d.elevation),
            d3.max(points, d => +d.elevation)
        ])
        .range([height - margin.bottom, margin.top]);

    // Génération de la courbe
    const line = d3.line()
        .x(d => xScale(d.KM))
        .y(d => yScale(+d.elevation))
    .curve(d3.curveCatmullRom.alpha(0.5));

    // Tracé du profil
    svg.append("path")
        .datum(points)
        .attr("fill", "none")
        .attr("stroke", "#2680fb")
        .attr("stroke-width", 2)
        .attr("d", line);

    // Axe horizontal
    svg.append("g")
        .attr("transform",
            `translate(0,${height - margin.bottom})`)
        .call(d3.axisBottom(xScale));

    // Axe vertical
    svg.append("g")
        .attr("transform",
            `translate(${margin.left},0)`)
        .call(d3.axisLeft(yScale));
}

	function mapSvgOnlyGraph(IDSVG,Etape,Parcours, GPXData)
	{
		console.log("Functionmapsvg");
					console.log(GPXData);
		GraphiqueSVG= funAddSvg(IDSVG);

		indexPassage = 1;

			//____________________________________________________________________________________________
			//																															*
			//	CREATION AFFICHAGE SELON LE TABLEAU DE POINT LU DANS LE FICHIER GPX 
			//
		
			// 			Lecture de chaque point sur le fichier et transformation 
			//			en valeur en Pourcent pour affichage
			//			au meme format de chaque fichier GPX
			LastPoint = null;
			for (var i = 0; i < GPXData.points.length; i++)
			{
				var Point = GPXData.points[i];
				if ( LastPoint != null )
				{
					// Premier point
					if (i ==1)
					{
						AddPointGraphique ( LastPoint, Point, GraphiqueSVG, true,false ,GPXData.stats.TotalKM, GPXData.stats.TotalELevation );
					}
					// Point finish
					else if (i == GPXData.points.length-1 )
					{
						AddPointGraphique ( LastPoint, Point, GraphiqueSVG, false,true ,GPXData.stats.TotalKM, GPXData.stats.TotalELevation );
					}
					else 
					{
						AddPointGraphique ( LastPoint, Point, GraphiqueSVG, false,false ,GPXData.stats.TotalKM, GPXData.stats.TotalELevation );
					}
				}
				LastPoint = Point;
			}	

			// AJOUT LIGNE Vertical Coordonnée Y DENIVELATION 

			intElevation = parseInt(ElevationMin / 100)
			// Ligne tous les 100 mètres
			ValueElevationArrondi = intElevation * 100;

			while (ValueElevationArrondi < ElevationMax )
			{
				AddLigneElevation(ValueElevationArrondi, GraphiqueSVG );	
				
				ValueElevationArrondi = ValueElevationArrondi +100;
			}

			// AJOUT LIGNE Horizontal Coordonnée X KM 
			TotalKM = GPXData.stats.TotalKM;
			if (TotalKM >50)
			{
				//Ajout Thick ligne tous les 10 km 
				NbrPart = parseInt(TotalKM/10);
				partKM = TotalKM / (TotalKM/10);
			}
			else if (TotalKM >25)
			{
				// Ajout Thick ligne tous les 5 km
				NbrPart = parseInt(TotalKM/5);
				partKM = TotalKM / (TotalKM/5);
			}
			else 
			{
				// Ajout Thick ligne tous les km 
				NbrPart = parseInt(TotalKM/1);
				partKM = TotalKM / (TotalKM/1);
			}
			console.log(partKM);
			// Ajout des ligne vertical du km
			for (var i = 0; i < NbrPart +1; i++)
			{
				AddLigneVertical(partKM * i,  GraphiqueSVG );	
			}
			console.log("Etape: ");
			console.log(Etape);
			// Ajout des ligne vertical des point passage
			for (var i = 0; i < Etape.ListPointPassage.ListItem.length ; i++)
			{
				AddLigneVerticalPointDePassage(Etape.ListPointPassage.ListItem[i].Distance,  GraphiqueSVG ,Etape.ListPointPassage.ListItem[i].Name ) ;	
			}
			console.log("Parcours: ");
			console.log(Parcours)
			// Ajout nombre de coureur restant a passer dans le point de passage sur le graphique
			// Reprise du dernier point de passage moins le point de passage avant dernier
			if (Parcours != undefined &&   Parcours.info != undefined && Parcours.info.ListLivePointDePassage != undefined )
			{
				console.log("Parcours info list point de passage");
				console.log(Parcours.info.ListLivePointDePassage);
				for (var i = 0; i < Parcours.info.ListLivePointDePassage.length ; i++)
				{
					// afin de mettre le texte au mileux du texte on va calculer le mileux selon la catégorie
					var DistanceEndPoint = parseFloat(Parcours.info.ListLivePointDePassage[i].Distance ) ;
					if (i == 0)
					{
						DistanceStartPoint = 0.0;
					}
					else
					{
						DistanceStartPoint = parseFloat(Parcours.info.ListLivePointDePassage[i-1].Distance);
					}
					console.log("DistanceEndPoint :" + DistanceEndPoint);
					console.log("DistanceStartPoint :" + DistanceStartPoint);
					console.log(Parcours.info.ListLivePointDePassage);
					AddTextCoureurRestantPointDePassage( DistanceStartPoint, DistanceEndPoint,  GraphiqueSVG , Parcours.info.ListLivePointDePassage[i].Name,Parcours.info.ListLivePointDePassage[i].ListCoureursRestant.length,Parcours);	
				}
			}
		}

function funProcessGPX( Customers) {

    /** @type {GPXData} */
    const GPXData = {
        points: [],
        stats: {
            TotalKM: 0,
            TotalDiminution: 0,
            TotalELevation: 0,
            ElevationMin: Infinity,
            ElevationMax: -Infinity,
            latMin: Infinity,
            latMax: -Infinity,
            lonMin: Infinity,
            lonMax: -Infinity,
            StartElevation: 0,
            FeneterElevation: 0
        }
    };

    let LastPoint = null;

    // Parcours des éléments GPX
    for (let i = 0; i < Customers.children.length; i++) {
				console.log(Customers.children[i]);
        const Trk = Customers.children[i];

        if (Trk.tagName.toLowerCase() !== "trk") {
            continue;
        }

        for (let j = 0; j < Trk.children.length; j++) {

            const TrkSeg = Trk.children[j];

            for (let m = 0; m < TrkSeg.children.length; m++) {

                const TrkPoint = TrkSeg.children[m];

                const eleNode = TrkPoint.getElementsByTagName("ele")[0];

                // Ignorer les points sans altitude ou coordonnées
                if (!eleNode || !eleNode.textContent) {
                    continue;
                }

                const elevation = parseFloat(eleNode.textContent);

                const lat = parseFloat(TrkPoint.getAttribute("lat"));
                const lon = parseFloat(TrkPoint.getAttribute("lon"));

                if (!Number.isFinite(elevation) ||
                    !Number.isFinite(lat) ||
                    !Number.isFinite(lon)) {
                    continue;
                }

                // Calcul des altitudes minimum et maximum
                GPXData.stats.ElevationMin =
                    Math.min(GPXData.stats.ElevationMin, elevation);

                GPXData.stats.ElevationMax =
                    Math.max(GPXData.stats.ElevationMax, elevation);

                // Création du point
                const point = {
                    elevation: elevation,
                    Lat: lat,
                    Lon: lon,
                    KM: 0,
                    TotalELevation: 0,
                    TotalDiminution: 0,
                    index: GPXData.points.length
                };

                // Premier point du parcours
                if (LastPoint === null) {

                    GPXData.stats.StartElevation = elevation;

                } else {

                    // Distance entre deux points
                    const KM = distance(
                        LastPoint.Lat,
                        LastPoint.Lon,
                        lat,
                        lon
                    );

                    GPXData.stats.TotalKM += KM;

                    // Calcul du dénivelé
                    const DiffElevation = Math.max(
                        0,
                        elevation - LastPoint.elevation
                    );

                    const DiffDiminution = Math.max(
                        0,
                        LastPoint.elevation - elevation
                    );

                    point.TotalELevation =
                        LastPoint.TotalELevation + DiffElevation;

                    point.TotalDiminution =
                        LastPoint.TotalDiminution + DiffDiminution;

                    point.KM = GPXData.stats.TotalKM;
                    GPXData.stats.TotalELevation =
                        point.TotalELevation;

                    GPXData.stats.TotalDiminution =
                        point.TotalDiminution;
                }

                // Limites géographiques
                GPXData.stats.latMin =
                    Math.min(GPXData.stats.latMin, lat);

                GPXData.stats.latMax =
                    Math.max(GPXData.stats.latMax, lat);

                GPXData.stats.lonMin =
                    Math.min(GPXData.stats.lonMin, lon);

                GPXData.stats.lonMax =
                    Math.max(GPXData.stats.lonMax, lon);

                // Ajout du point
                GPXData.points.push(point);

                LastPoint = point;
            }
        }
    }

    // Amplitude altimétrique
    if (GPXData.points.length > 0) {
        GPXData.stats.FeneterElevation =
            GPXData.stats.ElevationMax -
            GPXData.stats.ElevationMin;
    }
	console.log("GpxData");
	console.log(GPXData);
    return GPXData;
}
// Couleur selon l'altitude : bleu foncé (bas) -> bleu clair (haut), en 10 paliers
function couleurAltitude(altitude, min, max) {
    const ratio = max > min ? (altitude - min) / (max - min) : 0;
    const palier = Math.min(9, Math.floor(ratio * 10));
  const teinte = 140 - (palier / 9) * 30;       // 140 -> 110
 const luminosite = 36 + (palier / 9) * 24;    // 36 % -> 60 %
    return `hsl(${teinte}, 90%, ${luminosite}%)`;
}


// Tracé du parcours, coloré selon l'altitude
function dessinerTrace(Points, Stats, mymap) {

    // Contour blanc pour bien détacher le tracé du fond
    L.polyline(Points.map(p => [p.Lat, p.Lon]), {
        color: "white", weight: 9, opacity: 0.9
    }).addTo(mymap);

    const dessiner = (segment, couleur) =>
        L.polyline(segment, { color: couleur, weight: 5, opacity: 1 }).addTo(mymap);

    let segment = [];
    let couleur = null;

    for (let i = 1; i < Points.length; i++) {
        const a = Points[i - 1];
        const b = Points[i];
        const c = couleurAltitude((a.elevation + b.elevation) / 2, Stats.ElevationMin, Stats.ElevationMax);

        // Nouvelle couleur : on termine la ligne en cours et on en commence une autre
        if (c !== couleur) {
            if (segment.length > 1) dessiner(segment, couleur);
            segment = [[a.Lat, a.Lon]];
            couleur = c;
        }
        segment.push([b.Lat, b.Lon]);
    }
    if (segment.length > 1) dessiner(segment, couleur);
}

function funCreateDrawerMap(GPXData, idMap, GraphiqueSVG) {

    // Vérification des données
    if (!GPXData || !GPXData.points || GPXData.points.length < 2) {
        console.error("Données GPX insuffisantes pour afficher la carte");
        return;
    }

    const Points = GPXData.points;
    const Stats = GPXData.stats;


    // Calcul du centre de la carte
    const MedLat = (Stats.latMin + Stats.latMax) / 2;
    const MedLon = (Stats.lonMin + Stats.lonMax) / 2;

    // Nettoyage du conteneur avant création
    idMap.textContent = "";

    // Création de la carte Leaflet
    const mymap = L.map(idMap, {
        center: [MedLat, MedLon],
        zoom: 15,
        zoomControl: true,
        scrollWheelZoom: false
    });

    // Fond swisstopo
       // Fond swisstopo en gris
    L.tileLayer("https://wmts.geo.admin.ch/1.0.0/ch.swisstopo.pixelkarte-grau/default/current/3857/{z}/{x}/{y}.jpeg", {
        maxNativeZoom: 18,
        maxZoom: 19,
        opacity: 0.7,
        attribution: '&copy; <a href="https://www.swisstopo.admin.ch" target="_blank" rel="noopener">swisstopo</a>'
    }).addTo(mymap);
    // Dessin du parcours
    let LastPoint = null;

    for (let i = 0; i < Points.length; i++) {

        const Point = Points[i];

        if (LastPoint !== null) {

            const xStart = (i === 1);
            const xFinish = (i === Points.length - 1);

            AddPoint(
                LastPoint,
                Point,
                mymap,
                GraphiqueSVG,
                xStart,
                xFinish
            );
        }

        LastPoint = Point;
    }

    // Lignes horizontales du profil altimétrique
    const ElevationMin = Stats.ElevationMin;
    const ElevationMax = Stats.ElevationMax;

    let ValueElevationArrondi =
        Math.floor(ElevationMin / 100) * 100;

    while (ValueElevationArrondi < ElevationMax) {

        AddLigneElevation(
            ValueElevationArrondi,
            GraphiqueSVG
        );

        ValueElevationArrondi += 100;
    }

    // Lignes verticales correspondant aux kilomètres
    const TotalKM = Stats.TotalKM;

    let IntervalleKM;

    if (TotalKM > 50) {
        IntervalleKM = 10;
    }
    else if (TotalKM > 25) {
        IntervalleKM = 5;
    }
    else {
        IntervalleKM = 1;
    }
	dessinerTrace(Points, Stats, mymap);
    const NbrPart = Math.floor(TotalKM / IntervalleKM);

    for (let i = 0; i <= NbrPart; i++) {

        AddLigneVertical(
            IntervalleKM * i,
            GraphiqueSVG
        );
    }

    // Ajustement automatique du cadrage
    const bounds = L.latLngBounds(
        [Stats.latMin, Stats.lonMin],
        [Stats.latMax, Stats.lonMax]
    );

    mymap.fitBounds(bounds, { padding: [20, 20] });

    return mymap;
}
var posXMax = -100000000000000;
		var posXMin = 100000000000000;
		var posYMax = -100000000000000;
		var posYMin = 100000000000000;
function AddPointGraphique(LastPoint,Point, GraphiqueSVG, xStart, xFinish)
{
		// Position de la ligne déniveller 
	if (LastPoint.KM > 0)
	{
	posX1 = TransformDistanceEnPxl(LastPoint.KM  ) + DecalageStartWidth;
	}
	else
	{
	posX1 =DecalageStartWidth;
	}

	posY1 = TransformElevationEnPxl(LastPoint.elevation ) + DecalageStartHeight;
		if (Point.KM > 0)
	{
			posX2 = TransformDistanceEnPxl(Point.KM, TotalKM) + DecalageStartWidth;
	}
	else
	{
	posX2 =   DecalageStartWidth;
	}

	Posy2 = TransformElevationEnPxl(Point.elevation) + DecalageStartHeight;
	
		/****** AJOUT LIGNE DU GRAPHIQUE ELEVATION****/
		var maLigne1 = document.createElementNS("http://www.w3.org/2000/svg",'line');

		// POsition Maximal et minimum
		if (posX1 > posXMax)
		{
			posXMax = posX1;
		}
		if (posX1 < posXMin)
		{
			posXMin = posX1;
		}

		if (posY1 > posYMax)
		{
			posYMax = posY1;
		}
		if (posY1 < posYMin)
		{
			posYMin = posY1;
		}

		maLigne1.setAttribute('id', 'LineElevation'+ Point.index );
		maLigne1.setAttribute('x1', posX1+ 'px');
		maLigne1.setAttribute('y1', posY1 + 'px');
		maLigne1.setAttribute('x2', posX2 +'px');
		maLigne1.setAttribute('y2', Posy2 +'px');
		maLigne1.setAttribute('stroke','#2680fb');
		maLigne1.setAttribute('stroke-width',3);
		maLigne1.setAttribute('stroke-linecap','round');
		
		GraphiqueSVG.appendChild(maLigne1);

		// /* Evénement ligne elevation */
		// document.getElementById('LineElevation'+ Point.index).addEventListener('click', function(e) 
		// {
		// 	e.currentTarget.setAttribute('stroke', '#ff00cc');
		// 	e.currentTarget.setAttribute('stroke-width', 10);
		// 	document.getElementById("Lat").value = LastPoint.Lat ;
		// 	document.getElementById("Len").value = LastPoint.Lon;
		// 	document.getElementById("ele").value = LastPoint.elevation;
		// 	document.getElementById("dist").value = LastPoint.KM;
		// });
}
function AddPoint(LastPoint, Point, mymap, GraphiqueSVG, xStart, xFinish) {

    // Segment du profil : dessiné pour CHAQUE point
    const ligne = document.createElementNS("http://www.w3.org/2000/svg", "line");
    ligne.setAttribute("x1", TransformDistanceEnPxl(LastPoint.KM) + DecalageStartWidth);
    ligne.setAttribute("y1", TransformElevationEnPxl(LastPoint.elevation) + DecalageStartHeight);
    ligne.setAttribute("x2", TransformDistanceEnPxl(Point.KM) + DecalageStartWidth);
    ligne.setAttribute("y2", TransformElevationEnPxl(Point.elevation) + DecalageStartHeight);
ligne.setAttribute("stroke", couleurAltitude(
    (LastPoint.elevation + Point.elevation) / 2,
    ElevationMin,
    ElevationMax
));
    ligne.setAttribute("stroke-width", 3);
    ligne.setAttribute("stroke-linecap", "round");
    GraphiqueSVG.appendChild(ligne);

    // Marqueurs de départ et d'arrivée
    const ajouterMarqueur = (p, couleur) => {
        L.marker([p.Lat, p.Lon], {
            icon: new L.Icon({
                iconUrl: `https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-${couleur}.png`,
                shadowUrl: "https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png",
                iconSize: [25, 41],
                iconAnchor: [12, 41],
                popupAnchor: [1, -34],
                shadowSize: [41, 41]
            })
        }).addTo(mymap);
    };
    if (xStart) ajouterMarqueur(LastPoint, "green");
    if (xFinish) ajouterMarqueur(Point, "red");

    // Repère à chaque nouveau kilomètre
    const km = Math.floor(Point.KM);
    if (km > uiCountKM) {
        uiCountKM = km;
        L.marker([Point.Lat, Point.Lon], {
            icon: L.divIcon({
                className: "",
                html: `<div style="width:22px;height:22px;box-sizing:border-box;border:2px solid white;border-radius:50%;background:#1388da;color:white;font:bold 10px/18px sans-serif;text-align:center">${km}</div>`,
                iconSize: [22, 22],
                iconAnchor: [11, 11]
            })
        }).addTo(mymap);
    }
}


	// Ajout texte entre chaque point passage
	function AddTextCoureurRestantPointDePassage( valueStart, valueEnd, GraphiqueSVG ,name,CoureurRestant, Parcours)
	{
		if (CoureurRestant > 0)
		{
			console.log("funAddTextCoureurRestantPointDePassage");
			var StartPxl = TransformDistanceEnPxl(valueStart) + DecalageStartWidth;
			var EndPxl = TransformDistanceEnPxl(valueEnd) + DecalageStartWidth;
			console.log(StartPxl);
			console.log(EndPxl);
			
			var HeightLine = Height + DecalageStartHeight;
		
			// 100 % des coureurs = Height-100;
			// 
			const total = Parcours.info.ListLivePointDePassage[0].ListCoureursArrivee.length;
			const HeightPourCent = total > 0 ? Math.min(100, CoureurRestant / total * 100) : 100;

			DistancenPxl = StartPxl + ((EndPxl -StartPxl) /2)

			var RectangleText = document.createElementNS("http://www.w3.org/2000/svg",'svg');
			RectangleText.setAttribute('x', (DistancenPxl-15)+ 'px');
			RectangleText.setAttribute('y', ((HeightLine - HeightPourCent)-30 )+'px');
			RectangleText.setAttribute('width',  '60px');
			RectangleText.setAttribute('height', '60px');
			RectangleText.setAttribute('fill','#3D6CA4');

			const circle = document.createElementNS('http://www.w3.org/2000/svg', "rect");
circle.setAttribute("x", "0");
circle.setAttribute("y", "0");
circle.setAttribute("width", "40");
circle.setAttribute("height", "30");
circle.setAttribute("fill", "steelblue");
			console.log("name :"+name);
			var useSVG = document.createElementNS('http://www.w3.org/2000/svg', 'image');
			if (name == "Roller")
			{
				console.log("RollerImg");
				useSVG.setAttribute('href','../images/Defi_Roller.svg');
			}
			if (name == "Course à pied")
			{
				console.log("CapImg");
				useSVG.setAttribute('href','../images/Defi_Coureur.svg');
			}
			if (name == "Natation")
			{
					console.log("NatationImg");
				useSVG.setAttribute('href','../images/Defi_Nageur.svg');
			}
			useSVG.setAttribute('fill','#3D6CA4');
			useSVG.setAttribute('x','35');
			useSVG.setAttribute('y','0');
			useSVG.setAttribute('width','30');
			useSVG.setAttribute('height','30');

			var RectangleNbrCoureur = document.createElementNS("http://www.w3.org/2000/svg",'rect');
			RectangleNbrCoureur.setAttribute('x', (StartPxl )+ 'px');
			RectangleNbrCoureur.setAttribute('y', (HeightLine - HeightPourCent)+ 'px');
			RectangleNbrCoureur.setAttribute('width', (EndPxl - StartPxl)+ 'px');
			RectangleNbrCoureur.setAttribute('height',  (HeightPourCent) +'px');
			RectangleNbrCoureur.setAttribute('fill','#3D6CA4');
			RectangleNbrCoureur.setAttribute("style","opacity:0.3");
			RectangleNbrCoureur.setAttribute('stroke-width',1);
			RectangleNbrCoureur.setAttribute('stroke-linecap','round');
			GraphiqueSVG.appendChild(RectangleNbrCoureur);

	var newText = document.createElementNS("http://www.w3.org/2000/svg",'text');
			newText.setAttributeNS(null,"x",  '5px');    
			newText.setAttributeNS(null,"y", '20px');
			newText.setAttributeNS(null,"font-size","14");
	newText.setAttribute('fill','#FFFFFF');
			var textNode = document.createTextNode(CoureurRestant);
			newText.appendChild(textNode);

			RectangleText.appendChild(useSVG);
			RectangleText.appendChild(circle);
			RectangleText.appendChild(newText);
			
			GraphiqueSVG.appendChild(RectangleText);
		
		}
	}