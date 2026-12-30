/* Page d'accueil : recherche d'une course par nom, lieu ou date */
(function () {
	'use strict';

	const champ = document.getElementById('RechercheCourse');
	const cartes = document.querySelectorAll('.carte-course');
	const annees = document.querySelectorAll('.annee-anciennes');
	const message = document.getElementById('AucuneCourse');

	/** Texte sans accents ni majuscules */
	function normaliser(texte) {
		return texte.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
	}

	function rechercher() {
		const mots = normaliser(champ.value).split(/\s+/).filter(Boolean);
		let trouvees = 0;
		cartes.forEach(function (carte) {
			const texte = normaliser(carte.dataset.recherche);
			const visible = mots.every(function (mot) { return texte.includes(mot); });
			carte.hidden = !visible;
			if (visible) { trouvees++; }
		});
		// Une année sans course trouvée disparaît avec son titre
		annees.forEach(function (annee) {
			annee.hidden = annee.querySelector('.carte-course:not([hidden])') === null;
		});
		message.hidden = mots.length === 0 || trouvees > 0;
	}

	champ.addEventListener('input', rechercher);
	// Retour depuis une course : le navigateur remet le texte tapé, on refait donc la recherche
	window.addEventListener('pageshow', rechercher);
})();
