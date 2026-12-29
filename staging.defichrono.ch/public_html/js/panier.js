/* Mes inscriptions : suppression d'une inscription et paiement Payrexx */
(function () {
	'use strict';

	const PANIER = window.PANIER;
	const erreur = document.getElementById('ErreurPanier');
	const boutonPayer = document.getElementById('BoutonPayer');
	const lienPayrexx = document.getElementById('LienPayrexx');

	function afficherErreur(texte) {
		erreur.textContent = texte;
		erreur.hidden = false;
		erreur.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
	}

	/** Envoie les champs à une action et rend le nombre qu'elle affiche */
	async function appeler(action, champs) {
		const reponse = await fetch('/actions/' + action, { method: 'POST', body: new URLSearchParams(champs) });
		if (!reponse.ok) {
			throw new Error('Erreur ' + reponse.status);
		}
		return Number.parseInt((await reponse.text()).trim(), 10);
	}

	async function supprimer(bouton) {
		if (!window.confirm("Supprimer l'inscription de " + bouton.dataset.nom + ' ?')) {
			return;
		}
		bouton.disabled = true;
		try {
			// 10 : inscription supprimée
			if (await appeler('action-cart-delete.php', { IDCoureur: bouton.dataset.id }) === 10) {
				window.location.reload();
				return;
			}
		} catch (e) {
			console.error(e);
		}
		afficherErreur("L'inscription n'a pas pu être supprimée, merci de réessayer.");
		bouton.disabled = false;
	}

	/** Enregistre la référence sur les inscriptions, puis ouvre la fenêtre de paiement */
	async function payer() {
		erreur.hidden = true;
		boutonPayer.disabled = true;
		try {
			const nombre = await appeler('action-cart-updatePayement.php', {
				LoginUpdateRegister: PANIER.login,
				OrderIDPayrexx: PANIER.reference
			});
			// Sans référence enregistrée, le paiement ne pourrait pas être relié aux inscriptions
			if (!(nombre > 0)) {
				throw new Error('Référence non enregistrée : ' + nombre);
			}
			lienPayrexx.setAttribute('data-href', 'https://defichrono.payrexx.com/fr/vpos'
				+ '?purpose=' + encodeURIComponent(PANIER.reference)
				+ '&amount=' + PANIER.total
				+ '&invoice_currency=1'
				+ '&contact_forename=' + encodeURIComponent(PANIER.prenom)
				+ '&contact_email=' + encodeURIComponent(PANIER.login));
			lienPayrexx.click();
		} catch (e) {
			console.error(e);
			afficherErreur("Le paiement n'a pas pu être ouvert, merci de réessayer.");
		}
		boutonPayer.disabled = false;
	}

	function apresPaiement(transaction) {
		const statut = transaction ? transaction.status : '';
		const id = '?ID=' + encodeURIComponent(PANIER.reference);
		if (statut === 'confirmed') {
			window.location.href = '/pages/member/PaiementAccepted.php' + id;
		} else if (statut === 'refused') {
			window.location.href = '/pages/member/PaiementDecliened.php' + id;
		} else {
			window.location.reload();
		}
	}

	document.querySelectorAll('.supprimer-inscription').forEach(function (bouton) {
		bouton.addEventListener('click', function () { supprimer(bouton); });
	});

	if (boutonPayer) {
		lienPayrexx.href = '#';
		window.jQuery(lienPayrexx).payrexxModal({ hidden: apresPaiement });
		boutonPayer.addEventListener('click', payer);
	}
})();
