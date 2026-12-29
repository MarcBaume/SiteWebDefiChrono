/**
 * Création des PDF : résultats (resultats.js) et factures (facture.js). Outils partagés avec les diplômes (diplome.js).
 *
 * ResultatsPdf.telecharger({
 *   titre, sousTitres: [], fichier,
 *   logos: [manifestation (à gauche) ou null, Défi Chrono (à droite, plus petit)],
 *   sections: [{ titre, entetes: [], lignes: [{ cellules: [], style }] }]
 * })
 * style : 'podium' (trois premiers), 'equipe' (titre d'équipe), 'membre' (membre d'équipe) ou absent
 */
window.ResultatsPdf = (function () {
	'use strict';

	// Chargées seulement au premier clic sur le bouton ; « integrity » refuse un fichier modifié
	const BIBLIOTHEQUES = [
		{
			url: 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/4.2.1/jspdf.umd.min.js',
			integrite: 'sha512-plOdviVmws4Y3JAvbnpfKb2hVxKM1lCwsi3vmElYRj+tiDLffZ4FVUj5a8vyKJ9pIgl8JCAHEJ4D1iUKBecswg=='
		},
		{
			url: 'https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/5.0.9/jspdf.plugin.autotable.min.js',
			integrite: 'sha512-p73fJ+Q5sCDFsEa54+EWEEWYipUV2Dc7L+E+yp6jSud5Ht1zbEqiI3OuatH5EDdDLxnOW/UN+FwBu8l+4klwLQ=='
		}
	];

	const MARGE = 10;
	const BLEU = [61, 108, 164];
	const TEXTE = [34, 54, 79];
	const GRIS = [90, 108, 130];

	// Taille maximale des logos (mm) : manifestation à gauche, Défi Chrono à droite
	const HAUTEUR_LOGOS = 18;
	const TAILLES_LOGOS = [{ largeur: 60, hauteur: HAUTEUR_LOGOS }, { largeur: 32, hauteur: 12 }];

	const MARGE_CELLULE = 1.4;
	const TAILLE_TEXTE = 8;

	// Colonnes ajustées à leur contenu, jamais coupées ; les autres se partagent la place restante
	const AJUSTEES = ['pos', 'Rang', 'Dos.', 'Année', 'Catégorie', 'Sexe', 'Temps', 'Écart', 'Prix'];
	const ALIGNEES_A_DROITE = ['Temps', 'Écart', 'Prix'];

	let chargement = null;

	function chargerScript(bibliotheque) {
		return new Promise(function (resolve, reject) {
			const script = document.createElement('script');
			script.src = bibliotheque.url;
			script.integrity = bibliotheque.integrite;
			script.crossOrigin = 'anonymous';
			script.onload = resolve;
			script.onerror = function () { reject(new Error('Chargement impossible : ' + bibliotheque.url)); };
			document.head.appendChild(script);
		});
	}

	function chargerBibliotheques() {
		if (!chargement) {
			chargement = BIBLIOTHEQUES.reduce(function (precedent, bibliotheque) {
				return precedent.then(function () { return chargerScript(bibliotheque); });
			}, Promise.resolve()).catch(function (erreur) {
				chargement = null; // permet de réessayer au clic suivant
				throw erreur;
			});
		}
		return chargement;
	}

	/** Les polices intégrées au PDF ne connaissent que les caractères d'Europe de l'Ouest : « Šimić » => « Simic ». */
	function versLatin(texte) {
		return String(texte)
			.replace(/[\u2018\u2019]/g, "'")
			.replace(/[\u2013\u2014]/g, '-')
			.replace(/\u0153/g, 'oe').replace(/\u0152/g, 'OE')
			.replace(/\u0142/g, 'l').replace(/\u0141/g, 'L')
			.replace(/\u0111/g, 'd').replace(/\u0110/g, 'D')
			.replace(/\u0131/g, 'i')
			.normalize('NFC')
			.replace(/[^\n\u0020-\u00ff]/g, function (caractere) {
				return caractere.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^\u0020-\u00ff]/g, '?');
			});
	}

	/** Charge un logo (SVG, JPG, PNG) et le convertit en JPEG léger ; null s'il est introuvable. */
	async function chargerLogo(adresse) {
		if (!adresse) { return null; }
		try {
			const image = new Image();
			image.src = adresse;
			await image.decode();
			const echelle = Math.min(1, 700 / Math.max(image.naturalWidth, image.naturalHeight));
			const canevas = document.createElement('canvas');
			canevas.width = Math.round(image.naturalWidth * echelle);
			canevas.height = Math.round(image.naturalHeight * echelle);
			const dessin = canevas.getContext('2d');
			dessin.fillStyle = '#FFFFFF';
			dessin.fillRect(0, 0, canevas.width, canevas.height);
			dessin.drawImage(image, 0, 0, canevas.width, canevas.height);
			return { donnees: canevas.toDataURL('image/jpeg', 0.92), largeur: canevas.width, hauteur: canevas.height };
		} catch (erreur) {
			console.warn('Logo absent du PDF : ' + adresse, erreur);
			return null; // le PDF reste utilisable sans logo
		}
	}

	/** Premier logo à gauche, second à droite ; retourne la hauteur occupée. */
	function dessinerLogos(pdf, logos) {
		logos.forEach(function (logo, index) {
			if (!logo) { return; }
			const echelle = Math.min(TAILLES_LOGOS[index].largeur / logo.largeur, TAILLES_LOGOS[index].hauteur / logo.hauteur);
			const largeur = logo.largeur * echelle;
			const hauteur = logo.hauteur * echelle;
			const x = index === 0 ? MARGE : 210 - MARGE - largeur;
			pdf.addImage(logo.donnees, 'JPEG', x, 8 + (HAUTEUR_LOGOS - hauteur) / 2, largeur, hauteur);
		});
		return logos.some(Boolean) ? HAUTEUR_LOGOS + 4 : 0;
	}

	function dessinerTitre(pdf, contenu, decalage) {
		pdf.setTextColor(...BLEU).setFont('helvetica', 'bold').setFontSize(16);
		pdf.text(versLatin(contenu.titre), MARGE, 16 + decalage);
		pdf.setTextColor(...GRIS).setFont('helvetica', 'normal').setFontSize(10);
		const lignes = pdf.splitTextToSize(versLatin(contenu.sousTitres.join(' - ')), 190);
		pdf.text(lignes, MARGE, 22 + decalage);
		return 22 + decalage + lignes.length * 4.5;
	}

	/** Largeur (mm) du texte le plus long d'une colonne. */
	function largeurColonne(pdf, section, index) {
		pdf.setFont('helvetica', 'bold').setFontSize(TAILLE_TEXTE);
		const textes = section.lignes.map(function (ligne) { return ligne.cellules[index] || ''; });
		const largeurs = textes.concat(section.entetes[index]).map(function (texte) {
			return pdf.getTextWidth(versLatin(texte));
		});
		return Math.max(...largeurs) + 2 * MARGE_CELLULE + 0.5;
	}

	function dessinerSection(pdf, section, y) {
		// Pas de titre isolé en bas de page
		if (y > 262) {
			pdf.addPage();
			y = 14;
		}
		if (section.titre) {
			pdf.setTextColor(...TEXTE).setFont('helvetica', 'bold').setFontSize(11);
			pdf.text(versLatin(section.titre), MARGE, y + 4);
			y += 6;
		}

		const styles = {};
		section.entetes.forEach(function (entete, index) {
			styles[index] = {};
			if (AJUSTEES.includes(entete)) {
				styles[index].cellWidth = largeurColonne(pdf, section, index);
			}
			if (ALIGNEES_A_DROITE.includes(entete)) {
				styles[index].halign = 'right';
			}
		});

		pdf.autoTable({
			startY: y,
			margin: { left: MARGE, right: MARGE, top: 14, bottom: 14 },
			head: [section.entetes.map(versLatin)],
			body: section.lignes.map(function (ligne) { return ligne.cellules.map(versLatin); }),
			theme: 'striped',
			rowPageBreak: 'avoid',
			styles: { font: 'helvetica', fontSize: TAILLE_TEXTE, cellPadding: MARGE_CELLULE, textColor: TEXTE, valign: 'middle' },
			headStyles: { fillColor: BLEU, textColor: 255 },
			alternateRowStyles: { fillColor: [241, 245, 250] },
			columnStyles: styles,
			didParseCell: function (donnees) {
				if (donnees.section === 'head') {
					if (ALIGNEES_A_DROITE.includes(section.entetes[donnees.column.index])) {
						donnees.cell.styles.halign = 'right';
					}
					return;
				}
				const style = section.lignes[donnees.row.index].style;
				if (style === 'podium' || style === 'equipe') {
					donnees.cell.styles.fontStyle = 'bold';
				}
				if (style === 'equipe') {
					donnees.cell.styles.fillColor = [227, 238, 250];
				}
				if (style === 'membre') {
					donnees.cell.styles.fillColor = 255;
					donnees.cell.styles.textColor = GRIS;
				}
			}
		});
		return pdf.lastAutoTable.finalY + 6;
	}

	function numeroterPages(pdf) {
		const date = new Date().toLocaleString('fr-CH', { dateStyle: 'short', timeStyle: 'short' });
		const total = pdf.getNumberOfPages();
		for (let page = 1; page <= total; page++) {
			pdf.setPage(page);
			pdf.setTextColor(...GRIS).setFont('helvetica', 'normal').setFontSize(8);
			pdf.text(versLatin('Défi Chrono - defichrono.ch - édité le ' + date), MARGE, 290);
			pdf.text('Page ' + page + ' / ' + total, 200, 290, { align: 'right' });
		}
	}

	async function telecharger(contenu) {
		const [logos] = await Promise.all([
			Promise.all((contenu.logos || []).map(chargerLogo)),
			chargerBibliotheques()
		]);
		const pdf = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', compress: true });
		pdf.setProperties({ title: versLatin(contenu.titre), author: versLatin('Défi Chrono') });
		contenu.sections.reduce(function (y, section) {
			return dessinerSection(pdf, section, y);
		}, dessinerTitre(pdf, contenu, dessinerLogos(pdf, logos)));
		numeroterPages(pdf);
		pdf.save(contenu.fichier);
	}

	return {
		telecharger: telecharger,
		// Utilisés aussi par diplome.js
		chargerBibliotheques: chargerBibliotheques,
		chargerLogo: chargerLogo,
		versLatin: versLatin
	};
})();
