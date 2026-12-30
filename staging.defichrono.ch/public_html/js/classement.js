/* Classement Défi Chrono : recherche, et détail d'un coureur caché jusqu'au clic sur sa ligne */
(function () {
	'use strict';

	const cadre = document.getElementById('CadreClassement');
	if (!cadre) { return; }
	// { etapes: [[titre, précisions]], types: [nom], coureurs: { rang de la ligne: [[étape, type, place, classés, temps, bonus]] } }
	const donnees = window.DETAILS_CLASSEMENT;

	function creer(balise, classe, ...enfants) {
		const element = document.createElement(balise);
		if (classe) { element.className = classe; }
		element.append(...enfants);
		return element;
	}

	function colonne(classe, titre, precision) {
		return creer('div', classe, creer('div', 'valeur', titre), precision ? creer('div', 'precision', precision) : '');
	}

	function creerDetail(courses) {
		const bloc = creer('div', 'detail-coureur', creer('div', 'course-detail entete-detail',
			creer('div', '', 'Course'), creer('div', '', 'Rang'), creer('div', '', 'Temps'), creer('div', 'points', 'Points')));
		courses.forEach(function (course) {
			const [etape, type, place, classes, temps, bonus] = course;
			bloc.append(creer('div', 'course-detail',
				colonne('', ...donnees.etapes[etape]),
				place ? colonne('', place + (classes ? ' sur ' + classes : ''), donnees.types[type]) : colonne('', '–'),
				colonne('', temps || '–'),
				colonne('points', String(donnees.points + bonus), bonus ? donnees.points + ' + ' + bonus : '')));
		});
		return bloc;
	}

	function basculer(ligne) {
		const bouton = ligne.querySelector('.bouton-detail');
		let detail = ligne.nextElementSibling;
		// Le détail est créé au premier clic
		if (!detail || !detail.classList.contains('ligne-detail')) {
			const cellule = creer('td', '', creerDetail(donnees.coureurs[ligne.dataset.detail]));
			cellule.colSpan = ligne.cells.length;
			detail = creer('tr', 'ligne-detail', cellule);
			detail.hidden = true;
			ligne.after(detail);
		}
		detail.hidden = !detail.hidden;
		bouton.setAttribute('aria-expanded', String(!detail.hidden));
	}

	cadre.addEventListener('click', function (evenement) {
		const ligne = evenement.target.closest('tr[data-detail]');
		if (ligne) { basculer(ligne); }
	});

	/** Texte sans accents ni majuscules */
	function normaliser(texte) {
		return texte.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
	}

	const champ = document.getElementById('RechercheClassement');
	// Pas de Array.from() : prototype.js le remplace par une version sans fonction
	const lignes = [...cadre.querySelectorAll('tbody tr')].map(function (ligne) {
		// Un nom caché (moins de 18 ans) ne peut pas être trouvé
		return { ligne: ligne, nom: ligne.dataset.detail === undefined ? null : normaliser(ligne.cells[1].textContent) };
	});

	/** Garde les coureurs dont le nom contient tous les mots saisis ; leur rang ne change pas. */
	function rechercher() {
		const mots = normaliser(champ.value).split(/\s+/).filter(Boolean);
		let trouve = false;
		lignes.forEach(function (element) {
			const visible = mots.length === 0 || (element.nom !== null && mots.every(function (mot) { return element.nom.includes(mot); }));
			element.ligne.hidden = !visible;
			trouve = trouve || visible;
			// Le détail ouvert suit son coureur
			const detail = element.ligne.nextElementSibling;
			if (detail && detail.classList.contains('ligne-detail')) {
				detail.hidden = !visible || element.ligne.querySelector('.bouton-detail').getAttribute('aria-expanded') !== 'true';
			}
		});
		cadre.hidden = !trouve;
		document.getElementById('AucunCoureur').hidden = trouve;
		if (mots.length > 0) { cadre.scrollTop = 0; } else { montrerChoisi(); }
	}
	champ.addEventListener('input', rechercher);

	/** Place la ligne choisie au milieu du tableau */
	function montrerChoisi() {
		const choisie = cadre.querySelector('.choisi');
		if (choisie) { cadre.scrollTop = choisie.offsetTop - (cadre.clientHeight - choisie.offsetHeight) / 2; }
	}
	montrerChoisi();
})();
