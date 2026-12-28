/* Page d'accueil : recherche d'une course par nom, lieu ou date */
(function () {
	'use strict';

	const champ = document.getElementById('RechercheCourse');
	const cartes = document.querySelectorAll('.carte-course');
	const titreAnciennes = document.getElementById('TitreAnciennes');
	const message = document.getElementById('AucuneCourse');

	/** Texte sans accents ni majuscules */
	function normaliser(texte) {
		return texte.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
	}

	function rechercher() {
		const mots = normaliser(champ.value).split(/\s+/).filter(Boolean);
		let trouvees = 0;
		let anciennes = 0;
		cartes.forEach(function (carte) {
			const texte = normaliser(carte.dataset.recherche);
			const visible = mots.every(function (mot) { return texte.includes(mot); });
			carte.hidden = !visible;
			if (visible) {
				trouvees++;
				// La carte est-elle après le titre des anciennes courses ?
				if (titreAnciennes.compareDocumentPosition(carte) & Node.DOCUMENT_POSITION_FOLLOWING) {
					anciennes++;
				}
			}
		});
		titreAnciennes.hidden = mots.length > 0 && anciennes === 0;
		message.hidden = mots.length === 0 || trouvees > 0;
	}

	champ.addEventListener('input', rechercher);
	// Retour depuis une course : le navigateur remet le texte tapé, on refait donc la recherche
	window.addEventListener('pageshow', rechercher);
})();
