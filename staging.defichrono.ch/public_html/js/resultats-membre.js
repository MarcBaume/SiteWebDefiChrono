/* Mes résultats : affiche les courses de l'athlète choisi */
(function () {
	'use strict';

	const section = document.getElementById('ResultatsAthlete');
	const titre = document.getElementById('TitreResultats');
	const message = document.getElementById('MessageResultats');
	const liste = document.getElementById('ListeResultats');
	const blocNiveau = document.getElementById('NiveauAthlete');
	const cartes = document.querySelectorAll('.carte-athlete');

	// Codes de action-read-racer-race-result-list (voir includes/athlete-fonctions.php)
	const ERREURS = {
		'-3': 'Votre session est terminée, merci de vous reconnecter.',
		'-4': "Cet athlète n'existe plus dans votre compte."
	};
	const ERREUR_GENERALE = "Les résultats n'ont pas pu être chargés, merci de réessayer.";

	let derniereDemande = 0;

	function creer(balise, classe, texte) {
		const element = document.createElement(balise);
		if (classe) { element.className = classe; }
		if (texte !== undefined) { element.textContent = texte; }
		return element;
	}

	function afficherMessage(texte, erreur) {
		message.textContent = texte;
		message.classList.toggle('erreur', erreur === true);
		message.hidden = texte === '';
	}

	/** Le rang, dans un rond de couleur pour le podium */
	function creerRang(place) {
		const podium = ['1', '2', '3'].includes(place);
		return creer('span', podium ? 'medaille medaille-' + place : '', place);
	}

	function creerClassements(classements) {
		const tableau = creer('table', 'tableau-resultats');
		const entete = tableau.createTHead().insertRow();
		['Rang', 'Classement', 'Temps', 'Écart'].forEach(function (nom) { entete.append(creer('th', '', nom)); });
		const corps = tableau.createTBody();
		classements.forEach(function (classement) {
			const ligne = corps.insertRow();
			const rang = creer('td', 'rang');
			rang.append(creerRang(classement.place));
			ligne.append(rang, creer('td', '', classement.type), creer('td', '', classement.temps), creer('td', '', classement.ecart));
		});
		return tableau;
	}

	function creerBoutonDiplome(edition, etape, nomEtape) {
		const bouton = creer('button', 'bouton-diplome');
		bouton.type = 'button';
		bouton.append(creer('i', 'fa fa-certificate'), 'Diplôme');
		if (nomEtape) { bouton.setAttribute('aria-label', 'Diplôme, ' + nomEtape); }
		const nom = titre.dataset.nom;
		bouton.addEventListener('click', async function () {
			bouton.disabled = true;
			afficherMessage('');
			try {
				await window.Diplome.telecharger({
					nom: nom,
					course: edition.course,
					annee: edition.annee,
					logo: edition.logo,
					etape: nomEtape,
					details: etape.details,
					temps: etape.classements[0].temps,
					classements: etape.classements
				});
			} catch (e) {
				console.error(e);
				afficherMessage("Le diplôme n'a pas pu être créé, merci de réessayer.", true);
				message.scrollIntoView({ behavior: 'smooth', block: 'center' });
			}
			bouton.disabled = false;
		});
		return bouton;
	}

	/** Course d'un seul jour : une ligne par classement */
	function creerCourseUnique(edition) {
		const etape = edition.etapes[0];
		const partie = creer('div', 'etape-edition');
		const entete = creer('div', 'entete-etape');
		entete.append(creer('p', 'details-etape', etape.details.join(' · ')));
		if (window.Diplome.possible(etape.classements)) { entete.append(creerBoutonDiplome(edition, etape, '')); }
		partie.append(entete, creerClassements(etape.classements));
		return partie;
	}

	/** Course à étapes : une ligne par étape, une colonne par classement, le général en premier */
	function creerTableauEtapes(edition) {
		const estGeneral = function (etape) { return etape.titre === 'Général'; };
		const etapes = edition.etapes.filter(estGeneral).concat(edition.etapes.filter(function (etape) { return !estGeneral(etape); }));
		const types = [...new Set(etapes.flatMap(function (etape) {
			return etape.classements.map(function (classement) { return classement.type; });
		}))];
		// Ce qui est pareil partout (le parcours, souvent) est écrit une seule fois
		const communs = etapes[0].details.filter(function (detail) {
			return etapes.every(function (etape) { return etape.details.includes(detail); });
		});

		const partie = creer('div', 'etape-edition');
		if (communs.length > 0) { partie.append(creer('p', 'details-etape', communs.join(' · '))); }
		const tableau = creer('table', 'tableau-etapes');
		const entete = tableau.createTHead().insertRow();
		['Étape', 'Temps'].concat(types, '').forEach(function (nom) { entete.append(creer('th', '', nom)); });
		const corps = tableau.createTBody();
		etapes.forEach(function (etape) {
			const ligne = corps.insertRow();
			if (estGeneral(etape)) { ligne.className = 'ligne-generale'; }
			const nom = creer('td');
			nom.append(creer('strong', '', etape.titre));
			const details = etape.details.filter(function (detail) { return !communs.includes(detail); });
			if (details.length > 0) { nom.append(creer('small', '', details.join(' · '))); }
			ligne.append(nom, creer('td', 'temps', etape.classements[0].temps));
			types.forEach(function (type) {
				const cellule = creer('td', 'rang');
				const classement = etape.classements.find(function (element) { return element.type === type; });
				if (classement) {
					cellule.append(creerRang(classement.place));
					if (classement.ecart) { cellule.append(creer('small', '', classement.ecart)); }
				}
				ligne.append(cellule);
			});
			const diplome = creer('td', 'cellule-diplome');
			if (window.Diplome.possible(etape.classements)) { diplome.append(creerBoutonDiplome(edition, etape, etape.titre)); }
			ligne.append(diplome);
		});
		const cadre = creer('div', 'cadre-tableau');
		cadre.append(tableau);
		partie.append(cadre);
		return partie;
	}

	function creerEdition(edition, ouverte) {
		const bloc = creer('details', 'edition');
		bloc.open = ouverte;
		const resume = creer('summary');
		resume.append(
			creer('span', 'annee-edition', edition.annee),
			creer('strong', '', edition.course),
			creer('i', 'fa fa-chevron-down')
		);
		bloc.append(resume);
		bloc.append(edition.etapes.length > 1 ? creerTableauEtapes(edition) : creerCourseUnique(edition));
		return bloc;
	}

	/** niveau : { place, total } ; place vide si l'athlète n'est pas classé, niveau null s'il n'a aucun résultat */
	function afficherNiveau(niveau, idAthlete) {
		blocNiveau.hidden = !niveau;
		if (!niveau) { return; }
		const place = document.getElementById('PlaceNiveau');
		place.textContent = niveau.place || '–';
		place.classList.toggle('longue', niveau.place > 99);
		document.getElementById('TotalNiveau').textContent = niveau.place
			? niveau.total + (niveau.total > 1 ? ' coureurs classés' : ' coureur classé')
			: 'Pas encore classé';
		document.getElementById('LienClassement').href = '/pages/member/classement.php?athlete=' + idAthlete;
	}

	async function choisir(carteChoisie) {
		const demande = ++derniereDemande;
		cartes.forEach(function (carte) {
			carte.classList.toggle('choisie', carte === carteChoisie);
			carte.setAttribute('aria-pressed', String(carte === carteChoisie));
		});
		titre.textContent = 'Résultats de ' + carteChoisie.dataset.nom;
		titre.dataset.nom = carteChoisie.dataset.nom;
		liste.replaceChildren();
		afficherNiveau(null);
		afficherMessage('Chargement des résultats...');
		section.hidden = false;
		// Pour retrouver cet athlète en revenant de la page du classement
		history.replaceState(null, '', '#athlete-' + carteChoisie.dataset.id);

		let donnees = null;
		try {
			const reponse = await fetch('/actions/action-read-racer-race-result-list.php', {
				method: 'POST',
				body: new URLSearchParams({ ID: carteChoisie.dataset.id })
			});
			donnees = await reponse.json();
		} catch (e) {
			console.error(e);
		}
		// Un autre athlète a été choisi pendant le chargement
		if (demande !== derniereDemande) { return; }

		if (!donnees || donnees.code !== 1) {
			afficherMessage((donnees && ERREURS[donnees.code]) || ERREUR_GENERALE, true);
			return;
		}
		afficherMessage(donnees.editions.length === 0 ? 'Aucun résultat trouvé pour cet athlète.' : '');
		afficherNiveau(donnees.niveau, carteChoisie.dataset.id);
		liste.append(...donnees.editions.map(function (edition, index) { return creerEdition(edition, index === 0); }));
		section.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
	}

	cartes.forEach(function (carte) {
		carte.addEventListener('click', function () { choisir(carte); });
	});
	const dejaChoisie = Array.from(cartes).find(function (carte) { return location.hash === '#athlete-' + carte.dataset.id; });
	if (dejaChoisie || cartes.length === 1) { choisir(dejaChoisie || cartes[0]); }
})();
