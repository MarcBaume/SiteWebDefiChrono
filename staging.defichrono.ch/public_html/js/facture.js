/* Page « Paiement accepté » : facture PDF, et attente de la confirmation du paiement */
(function () {
	'use strict';

	const FACTURE = window.FACTURE;
	const bouton = document.getElementById('BoutonFacture');
	const erreur = document.getElementById('ErreurFacture');

	// La confirmation de Payrexx arrive souvent quelques secondes après l'ouverture de la page
	const ATTENTE = 5000;
	const ESSAIS_MAX = 12;

	function attendreConfirmation() {
		const cle = 'attente-' + FACTURE.numero;
		const essais = Number(sessionStorage.getItem(cle)) || 0;
		if (essais < ESSAIS_MAX) {
			sessionStorage.setItem(cle, essais + 1);
			window.setTimeout(function () { window.location.reload(); }, ATTENTE);
		}
	}

	async function telechargerFacture() {
		erreur.hidden = true;
		bouton.disabled = true;
		const infos = ['Facture n° ' + FACTURE.numero];
		if (FACTURE.date) { infos.push('Date : ' + FACTURE.date); }
		infos.push('Client : ' + FACTURE.client, 'Paiement en ligne reçu', '',
			'Défichrono Baume', 'Rue des Alisiers 37', '2340 Le Noirmont', 'info@defichrono.ch');
		const montant = function (libelle, valeur, style) {
			return { cellules: [libelle, '', '', valeur], style: style };
		};
		try {
			await window.ResultatsPdf.telecharger({
				titre: 'Facture',
				sousTitres: [infos.join('\n')],
				fichier: 'facture-' + FACTURE.numero.replace(/[^A-Za-z0-9]+/g, '-') + '.pdf',
				logos: ['/images/LogoDefiChrono.svg', null],
				sections: [{
					titre: '',
					entetes: ['Athlète', 'Course', 'Parcours', 'Prix'],
					lignes: FACTURE.lignes.map(function (ligne) {
						return { cellules: [ligne.athlete, ligne.course, ligne.parcours, ligne.prix] };
					}).concat([
						montant('Total des inscriptions', FACTURE.inscriptions),
						montant(FACTURE.libelleFrais, FACTURE.frais),
						montant('Total payé', FACTURE.total, 'equipe')
					])
				}]
			});
		} catch (e) {
			console.error(e);
			erreur.textContent = "La facture n'a pas pu être créée, merci de réessayer.";
			erreur.hidden = false;
		}
		bouton.disabled = false;
	}

	if (FACTURE.paye) {
		bouton.addEventListener('click', telechargerFacture);
	} else {
		attendreConfirmation();
	}
})();
