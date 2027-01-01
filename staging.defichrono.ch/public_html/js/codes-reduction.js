/* Codes de réduction : formulaire, recherche et export (pages/admin/inscriptions/form-Discount-Code.php) */
(function () {
	'use strict';

	const formulaire = document.getElementById('FormCode');
	const champs = formulaire.elements;
	const erreur = document.getElementById('ErreurCode');
	const bouton = formulaire.querySelector('button[type="submit"]');

	const VALEURS = {
		chf: { libelle: 'Montant en CHF', min: 0.05, max: 7999, step: 0.05 },
		pourcent: { libelle: 'Réduction en %', min: 1, max: 100, step: 1 },
		etapes: { libelle: "Nombre d'étapes offertes", min: 1, max: 9, step: 1 }
	};
	const ERREURS = {
		'-2': 'Un champ est incomplet ou faux.',
		'-3': 'Votre session a expiré. Reconnectez-vous, puis recommencez.',
		'-4': "Votre compte ne peut pas gérer les codes de cette course.",
		'-5': 'Ce code existe déjà pour une autre course ou une autre année. Choisissez-en un autre.'
	};

	/* ------------------------------ Formulaire ------------------------------ */

	function texteValeur() {
		const valeur = champs.Valeur.value;
		const type = champs.TypeValeur.value;
		if (type === 'chf') { return valeur + ' CHF de réduction'; }
		if (type === 'pourcent') { return valeur + ' % de réduction'; }
		return valeur + (Number(valeur) > 1 ? ' étapes offertes' : ' étape offerte');
	}

	function resumer() {
		const type = champs.TypeCode.value;
		const code = champs.Code.value.trim();
		const nombre = Number(champs.NbrCode.value);
		if (!champs.Valeur.value || (type !== 'personne' && !nombre) || (type !== 'aleatoire' && !code)) {
			return '';
		}
		if (type === 'aleatoire') {
			return nombre + (nombre > 1 ? ' codes différents' : ' code') + ', par exemple « ' + code + 'K7M2QX », avec ' + texteValeur() + (nombre > 1 ? ' chacun.' : '.');
		}
		if (type === 'commun') {
			return 'Le code « ' + code + ' », utilisable ' + nombre + ' fois, avec ' + texteValeur() + '.';
		}
		return 'Le code « ' + code + ' », pour une seule personne, avec ' + texteValeur() + '.';
	}

	function actualiser() {
		const type = champs.TypeCode.value;
		formulaire.querySelectorAll('[data-pour]').forEach(function (bloc) {
			const utile = bloc.dataset.pour.split(' ').includes(type);
			bloc.hidden = !utile;
			bloc.querySelector('input').disabled = !utile;
		});
		document.getElementById('LibelleCode').textContent = type === 'aleatoire' ? 'Début du code (facultatif)' : 'Code';
		document.getElementById('LibelleNombre').textContent = type === 'commun' ? "Nombre d'utilisations" : 'Nombre de codes';
		champs.Code.required = type !== 'aleatoire';
		champs.Code.minLength = type === 'aleatoire' ? 0 : 3;

		const valeur = VALEURS[champs.TypeValeur.value];
		document.getElementById('LibelleValeur').textContent = valeur.libelle;
		['min', 'max', 'step'].forEach(function (limite) { champs.Valeur[limite] = valeur[limite]; });

		const resume = document.getElementById('Resume');
		resume.textContent = resumer();
		resume.hidden = resume.textContent === '';
	}

	function afficherErreur(texte) {
		erreur.textContent = texte;
		erreur.hidden = false;
		bouton.disabled = false;
	}

	formulaire.addEventListener('input', actualiser);
	formulaire.addEventListener('submit', function (evenement) {
		evenement.preventDefault();
		bouton.disabled = true;
		erreur.hidden = true;
		const nombre = champs.TypeCode.value === 'personne' ? 1 : Number(champs.NbrCode.value);

		fetch('/actions/action-discount-code-add.php', { method: 'POST', body: new FormData(formulaire) })
			.then(function (reponse) { return reponse.text(); })
			.then(function (texte) {
				// Un ancien fichier inclus peut ajouter des blancs autour de la réponse
				const code = texte.replace(/\uFEFF/g, '').trim();
				if (code === '1') {
					window.location.href = '?IdRace=' + formulaire.dataset.idCourse + '&crees=' + nombre;
				} else {
					afficherErreur(ERREURS[code] || "Les codes n'ont pas été créés. Réessayez dans un moment.");
				}
			})
			.catch(function () { afficherErreur('Pas de connexion. Vérifiez dans la liste si les codes ont été créés avant de recommencer.'); });
	});
	actualiser();

	/* -------------------------------- Liste -------------------------------- */

	const tableau = document.getElementById('TableauCodes');
	if (!tableau) {
		return;
	}
	const lignes = Array.from(tableau.tBodies[0].rows);
	const recherche = document.getElementById('RechercheCode');
	const filtre = document.getElementById('FiltreEtat');

	function filtrer() {
		const mot = recherche.value.trim().toLowerCase();
		lignes.forEach(function (ligne) {
			const texte = (ligne.cells[0].textContent + ' ' + ligne.cells[2].textContent).toLowerCase();
			ligne.hidden = !texte.includes(mot) || (filtre.value !== '' && ligne.dataset.etat !== filtre.value);
		});
		const vide = lignes.every(function (ligne) { return ligne.hidden; });
		tableau.hidden = vide;
		document.getElementById('AucunCode').hidden = !vide;
	}
	recherche.addEventListener('input', filtrer);
	filtre.addEventListener('change', filtrer);

	function celluleCsv(cellule) {
		let texte = cellule.textContent.trim();
		// Excel prendrait ces débuts de texte pour une formule
		if (/^[=+\-@\t]/.test(texte)) {
			texte = "'" + texte;
		}
		return '"' + texte.replace(/"/g, '""') + '"';
	}

	// Seules les lignes affichées sont exportées
	document.getElementById('ExporterCodes').addEventListener('click', function () {
		const visibles = [tableau.tHead.rows[0]].concat(lignes.filter(function (ligne) { return !ligne.hidden; }));
		const csv = visibles.map(function (ligne) { return Array.from(ligne.cells).map(celluleCsv).join(';'); }).join('\r\n');
		const lien = document.createElement('a');
		lien.href = URL.createObjectURL(new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8' }));
		lien.download = tableau.dataset.fichier;
		lien.click();
		setTimeout(function () { URL.revokeObjectURL(lien.href); }, 1000);
	});
})();
