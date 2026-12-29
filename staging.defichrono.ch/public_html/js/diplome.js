/**
 * Diplôme PDF d'une course (A4 paysage), avec les outils de resultats-pdf.js.
 *
 * Diplome.telecharger({
 *   nom, course, annee, etape (ou ''), details: [], temps, logo (adresse ou null),
 *   classements: [{ type, place }]
 * })
 */
window.Diplome = (function () {
	'use strict';

	const LARGEUR = 297;
	const HAUTEUR = 210;
	const MILIEU = LARGEUR / 2;
	const BLEU = [61, 108, 164];
	const BLEU_CLAIR = [188, 221, 253];
	const TEXTE = [34, 54, 79];
	const GRIS = [68, 86, 108];
	// Couleurs du podium, comme sur le site : fond et texte
	const PODIUM = {
		1: [[246, 211, 101], [92, 67, 0]],
		2: [[213, 218, 224], [58, 67, 77]],
		3: [[230, 178, 138], [90, 46, 14]]
	};
	const CLASSEMENTS_MAX = 5;

	/** Texte centré, réduit si nécessaire pour tenir sur une ligne */
	function ecrire(pdf, texte, x, y, largeur, taille, couleur, style) {
		const propre = window.ResultatsPdf.versLatin(texte);
		pdf.setFont('helvetica', style || 'normal').setFontSize(taille).setTextColor(...couleur);
		const occupee = pdf.getTextWidth(propre);
		if (occupee > largeur) { pdf.setFontSize(taille * largeur / occupee); }
		pdf.text(propre, x, y, { align: 'center' });
	}

	function dessinerCadre(pdf) {
		pdf.setDrawColor(...BLEU).setLineWidth(1.6).rect(8, 8, LARGEUR - 16, HAUTEUR - 16);
		pdf.setDrawColor(...BLEU_CLAIR).setLineWidth(0.8).rect(11, 11, LARGEUR - 22, HAUTEUR - 22);
	}

	function dessinerLogo(pdf, logo, aDroite, largeurMax, hauteurMax) {
		if (!logo) { return; }
		const echelle = Math.min(largeurMax / logo.largeur, hauteurMax / logo.hauteur);
		const largeur = logo.largeur * echelle;
		const hauteur = logo.hauteur * echelle;
		pdf.addImage(logo.donnees, 'JPEG', aDroite ? LARGEUR - 20 - largeur : 20, 18 + (hauteurMax - hauteur) / 2, largeur, hauteur);
	}

	/** Une case par classement : « 3e rang », puis « Hommes 30 » */
	function dessinerRangs(pdf, classements) {
		const ecart = 6;
		const largeur = Math.min(62, (LARGEUR - 48 - ecart * (classements.length - 1)) / classements.length);
		let x = MILIEU - (largeur * classements.length + ecart * (classements.length - 1)) / 2;
		classements.forEach(function (classement) {
			const couleurs = PODIUM[classement.place] || [[227, 238, 250], TEXTE];
			pdf.setFillColor(...couleurs[0]).roundedRect(x, 137, largeur, 27, 3, 3, 'F');
			const rang = classement.place + (classement.place === '1' ? 'er' : 'e') + ' rang';
			ecrire(pdf, rang, x + largeur / 2, 150, largeur - 6, 22, couleurs[1], 'bold');
			ecrire(pdf, classement.type, x + largeur / 2, 158.5, largeur - 6, 12, couleurs[1]);
			x += largeur + ecart;
		});
	}

	function classementsAvecRang(classements) {
		return classements.filter(function (classement) { return /^[1-9]\d*$/.test(classement.place); });
	}

	async function telecharger(contenu) {
		const [logoCourse, logoSite] = await Promise.all([
			window.ResultatsPdf.chargerLogo(contenu.logo),
			window.ResultatsPdf.chargerLogo('/images/LogoDefiChrono.svg'),
			window.ResultatsPdf.chargerBibliotheques()
		]);
		const pdf = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', orientation: 'landscape', compress: true });
		const versLatin = window.ResultatsPdf.versLatin;
		const course = (contenu.course + ' ' + contenu.annee).trim();
		pdf.setProperties({ title: versLatin('Diplôme - ' + contenu.nom + ' - ' + course), author: versLatin('Défi Chrono') });

		dessinerCadre(pdf);
		dessinerLogo(pdf, logoCourse, false, 60, 26);
		dessinerLogo(pdf, logoSite, true, 44, 18);

		ecrire(pdf, 'Diplôme', MILIEU, 58, 150, 44, BLEU, 'bold');
		ecrire(pdf, 'décerné à', MILIEU, 70, 150, 15, GRIS);
		ecrire(pdf, contenu.nom, MILIEU, 86, 240, 36, TEXTE, 'bold');
		pdf.setDrawColor(...BLEU).setLineWidth(0.6).line(MILIEU - 45, 92, MILIEU + 45, 92);
		ecrire(pdf, course, MILIEU, 106, 240, 24, BLEU, 'bold');
		ecrire(pdf, [contenu.etape].concat(contenu.details).filter(Boolean).join(' - '), MILIEU, 115, 240, 14, GRIS);
		if (contenu.temps) {
			ecrire(pdf, 'Temps : ' + contenu.temps, MILIEU, 129, 200, 20, TEXTE, 'bold');
		}
		dessinerRangs(pdf, classementsAvecRang(contenu.classements).slice(0, CLASSEMENTS_MAX));
		ecrire(pdf, 'Félicitations pour cette performance !', MILIEU, 180, 200, 15, TEXTE);
		ecrire(pdf, 'Chronométrage : Défi Chrono - defichrono.ch', MILIEU, 191, 200, 10, GRIS);

		const fichier = ['diplome', course, contenu.etape, contenu.nom].filter(Boolean).join('-')
			.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^A-Za-z0-9]+/g, '-').toLowerCase();
		pdf.save(fichier + '.pdf');
	}

	return {
		telecharger: telecharger,
		/** Pas de diplôme sans rang (abandon, non classé) */
		possible: function (classements) { return classementsAvecRang(classements).length > 0; }
	};
})();
