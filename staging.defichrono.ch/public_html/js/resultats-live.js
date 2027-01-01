/**
 * Mise à jour automatique de pages/resultats-live.php.
 * Interroge api/api-resultats-live.php et redessine le classement quand il a changé.
 */
(function () {
	'use strict';

	const INTERVALLE = 15000;       // entre deux demandes
	const DELAI_REPONSE = 10000;    // au-delà, la demande est abandonnée

	const url = window.CONFIG_RESULTATS.urlApi;
	const etat = document.getElementById('EtatDirect');
	if (!url || !etat) {
		return;
	}

	const message = document.getElementById('Informations');
	let version = '';
	let minuterie = 0;
	let enCours = false;

	function afficherEtat(classe, texte) {
		etat.className = 'etat-direct ' + classe;
		etat.lastElementChild.textContent = texte;
	}

	async function demander() {
		const abandon = new AbortController();
		const delai = setTimeout(function () { abandon.abort(); }, DELAI_REPONSE);
		try {
			const reponse = await fetch(url + '&version=' + encodeURIComponent(version), { signal: abandon.signal, cache: 'no-store' });
			const contenu = await reponse.json();
			if (!reponse.ok || !contenu.success) {
				throw new Error(contenu.error || 'Erreur ' + reponse.status);
			}
			return contenu.data;
		} finally {
			clearTimeout(delai);
		}
	}

	async function actualiser() {
		if (enCours) {
			return;
		}
		enCours = true;
		clearTimeout(minuterie);
		try {
			const donnees = await demander();
			if (donnees.resultats) {
				window.Resultats.actualiser(donnees.resultats);
				version = donnees.version;
				message.hidden = true;
			}
			if (version === '') {
				message.hidden = false;
				afficherEtat('attente', 'En attente des premiers résultats');
			} else {
				const heure = new Date(donnees.date * 1000).toLocaleString('fr-CH',
					{ day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit' });
				afficherEtat('connecte', 'En direct · derniers résultats reçus le ' + heure);
			}
		} catch (erreur) {
			console.error('Résultats en direct indisponibles', erreur);
			afficherEtat('coupe', 'Connexion perdue, nouvel essai dans quelques secondes');
		} finally {
			enCours = false;
			// Un onglet caché ne demande rien ; il se met à jour quand on y revient
			if (!document.hidden) {
				minuterie = setTimeout(actualiser, INTERVALLE);
			}
		}
	}

	document.addEventListener('visibilitychange', function () {
		clearTimeout(minuterie);
		if (!document.hidden) {
			actualiser();
		}
	});
	actualiser();
})();
