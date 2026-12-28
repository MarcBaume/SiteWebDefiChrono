/* Mon compte : fiche d'un athlète (ajout, modification, suppression) */
(function () {
	'use strict';

	const fiche = document.getElementById('FicheAthlete');
	const formulaire = document.getElementById('FormAthlete');
	const formSupprimer = document.getElementById('FormSupprimer');
	const boutonSupprimer = document.getElementById('BoutonSupprimer');
	const erreur = document.getElementById('ErreurFiche');
	const cartes = document.querySelectorAll('.carte-athlete');
	const CHAMPS = ['ID', 'prenom', 'nom', 'dateNaissance', 'sexe', 'email', 'adresse', 'zip', 'ville', 'pays', 'club'];

	// Réponses de action-member-add et action-member-update (voir includes/athlete-fonctions.php)
	const ERREURS = {
		'-2': 'Merci de vérifier les données.',
		'-3': 'Votre session est terminée, merci de vous reconnecter.',
		'-4': "Cet athlète n'existe plus dans votre compte."
	};

	function champ(nom) {
		return formulaire.elements[nom];
	}

	function afficherErreur(texte, nomChamp) {
		erreur.textContent = texte;
		erreur.hidden = texte === '';
		CHAMPS.forEach(function (nom) { champ(nom).classList.toggle('champ-faux', nom === nomChamp); });
		if (nomChamp) {
			champ(nomChamp).focus();
		}
	}

	/** athlete : un élément de ATHLETES, ou null pour un ajout */
	function ouvrirFiche(athlete, carteChoisie) {
		CHAMPS.forEach(function (nom) { champ(nom).value = athlete ? athlete[nom] : ''; });
		formulaire.action = '/actions/action-member-' + (athlete ? 'update' : 'add') + '.php';
		formSupprimer.elements.ID.value = athlete ? athlete.ID : '';
		boutonSupprimer.hidden = !athlete;
		document.getElementById('TitreFiche').textContent = athlete
			? 'Modifier ' + athlete.prenom + ' ' + athlete.nom
			: 'Nouvel athlète';
		afficherErreur('');
		marquerCarte(carteChoisie);
		fiche.hidden = false;
		fiche.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		champ('prenom').focus({ preventScroll: true });
	}

	function marquerCarte(carteChoisie) {
		cartes.forEach(function (carte) {
			carte.classList.toggle('choisie', carte === carteChoisie);
			carte.setAttribute('aria-expanded', String(carte === carteChoisie));
		});
	}

	/** Premier champ faux : [message, nom du champ], ou null */
	function chercherErreur() {
		const texte = function (nom) { return champ(nom).value.trim(); };
		const annee = Number(texte('dateNaissance'));
		if (texte('prenom') === '') { return ["Merci d'indiquer le prénom.", 'prenom']; }
		if (texte('nom') === '') { return ["Merci d'indiquer le nom.", 'nom']; }
		if (!/^\d{4}$/.test(texte('dateNaissance')) || annee < 1900 || annee > new Date().getFullYear()) {
			return ["Merci d'indiquer l'année de naissance, par exemple 1988.", 'dateNaissance'];
		}
		if (texte('sexe') === '') { return ["Merci d'indiquer le genre.", 'sexe']; }
		if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(texte('email'))) {
			return ["Merci d'indiquer une adresse e-mail valable.", 'email'];
		}
		if (texte('zip').length < 4) { return ["Merci d'indiquer le NPA.", 'zip']; }
		if (texte('ville').length < 2) { return ["Merci d'indiquer la localité.", 'ville']; }
		return null;
	}

	async function enregistrer(evenement) {
		evenement.preventDefault();
		const faute = chercherErreur();
		if (faute) {
			afficherErreur(faute[0], faute[1]);
			return;
		}
		afficherErreur('');
		const bouton = evenement.submitter || formulaire.querySelector('.bouton-principal');
		bouton.disabled = true;
		const ajout = champ('ID').value === '';
		try {
			const reponse = await fetch(formulaire.action, { method: 'POST', body: new FormData(formulaire) });
			const code = (await reponse.text()).trim();
			if (reponse.ok && code === '1') {
				window.location.href = '/pages/member/index.php?message=' + (ajout ? 'ajoute' : 'enregistre');
				return;
			}
			afficherErreur(ERREURS[code] || "L'athlète n'a pas pu être enregistré, merci de réessayer.");
		} catch (e) {
			afficherErreur("L'athlète n'a pas pu être enregistré. Vérifiez votre connexion et réessayez.");
		}
		bouton.disabled = false;
	}

	cartes.forEach(function (carte) {
		carte.addEventListener('click', function () {
			ouvrirFiche(window.ATHLETES[Number(carte.dataset.athlete)], carte);
		});
	});
	document.getElementById('BoutonAjouter').addEventListener('click', function () { ouvrirFiche(null, null); });
	document.getElementById('BoutonAnnuler').addEventListener('click', function () {
		fiche.hidden = true;
		marquerCarte(null);
	});
	formulaire.addEventListener('submit', enregistrer);
	formSupprimer.addEventListener('submit', function (evenement) {
		if (!window.confirm('Supprimer ' + champ('prenom').value + ' ' + champ('nom').value + ' de votre compte ?')) {
			evenement.preventDefault();
		}
	});

	// Le message ne doit pas revenir si on recharge la page
	if (window.location.search.includes('message=')) {
		window.history.replaceState(null, '', window.location.pathname);
	}
})();
