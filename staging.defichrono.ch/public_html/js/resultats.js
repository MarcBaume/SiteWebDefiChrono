/**
 * Affichage des résultats (pages/resultats.php).
 * La configuration est fournie par PHP dans window.CONFIG_RESULTATS.
 */
(function () {
	'use strict';

	const config = window.CONFIG_RESULTATS;
	const formulaire = document.getElementById('FormSendIndfo');
	const zoneResultats = document.getElementById('ViewLiveCoureur');

	const POINT_DEPART = 1;
	const POINT_ARRIVEE = 2;

	// Champs à lire dans les données selon le type de classement
	const CHAMPS = {
		Scratch: { position: 'Position', temps: 'Temps', ecart: 'Ecart' },
		Sexe: { position: 'PositionSexe', temps: 'Temps', ecart: 'EcartSexe' },
		Categorie: { position: 'PositionCategorie', temps: 'TempsCat', ecart: 'EcartCategorie' }
	};
	const champs = CHAMPS[config.typeClassement] || CHAMPS.Scratch;
	const estScratch = champs === CHAMPS.Scratch;

	/* ------------------------------ Outils ------------------------------ */

	/** Les données du classement général sont de la forme { _Value: "..." }, celles du live sont directes. */
	function valeur(champ) {
		const brut = champ !== null && typeof champ === 'object' ? champ._Value : champ;
		return brut === null || brut === undefined ? '' : String(brut).trim();
	}

	/** "00:47:47.2400000" => "47:47" */
	function formaterTemps(temps) {
		return valeur(temps).split('.')[0].replace(/^00:/, '');
	}

	/** Texte sans accents ni majuscules, pour la recherche. */
	function normaliserTexte(texte) {
		return texte.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
	}

	/** Crée un élément ; les enfants sont des textes ou des éléments (jamais du HTML). */
	function creer(balise, classe, ...enfants) {
		const element = document.createElement(balise);
		if (classe) {
			element.className = classe;
		}
		element.append(...enfants);
		return element;
	}

	function icone(nom, classe) {
		return creer('i', 'fa fa-' + nom + (classe ? ' ' + classe : ''));
	}

	function iconeSexe(sexe) {
		return sexe === 'H' ? icone('male', 'icone-homme') : icone('female', 'icone-femme');
	}

	/** Modifie les paramètres indiqués puis recharge la page. */
	function envoyer(parametres) {
		Object.keys(parametres).forEach(function (nom) {
			formulaire.elements[nom].value = parametres[nom];
		});
		formulaire.submit();
	}

	function afficherMessage(texte) {
		const message = document.getElementById('Informations');
		message.textContent = texte;
		message.hidden = false;
	}

	/* ------------------------ Lecture des données ------------------------ */

	/** Donne la même forme aux coureurs du live et à ceux du classement général. */
	function lireCoureur(resultat) {
		const source = resultat.Coureur;
		const categorie = source.Categorie || source;
		const membres = [];
		for (let n = 1; n <= 6; n++) {
			const membre = config.general
				? valeur(source['NomCoureur' + n]) + ' ' + valeur(source['PrenomCoureur' + n])
				: valeur(source['Coureur' + n]);
			membres.push(membre.trim());
		}
		return {
			dossard: valeur(resultat.NumeroDossard) || valeur(source.NumeroDossard),
			nom: (valeur(source.Nom) + ' ' + valeur(source.Prenom)).trim(),
			annee: valeur(source.AnneeNaissance),
			localite: valeur(source.localite),
			club: valeur(source.Club),
			equipe: valeur(source.NomEquipe),
			sexe: valeur(source.Sexe),
			// Un relais a un nom d'équipe et au moins deux coureurs
			estRelais: valeur(source.NomEquipe) !== '' && membres[1] !== '',
			membres: membres.filter(function (membre) { return membre !== ''; }),
			categorie: {
				code: valeur(categorie.NumCategorie),
				nom: valeur(categorie.NomCategorie),
				annees: [valeur(categorie.debutAnnee), valeur(categorie.finAnnee)].filter(Boolean).join(' - '),
				libelle: valeur(categorie.NomCategorie) + ' ' + valeur(categorie.debutAnnee) + ' - ' + valeur(categorie.finAnnee)
			},
			classement: resultat.CLassementScratch,
			tempsPassage: source.ListTempsPointPassage || [],
			classementsPassage: source.ListClassementPointPassage || [],
			etapes: resultat.ListResultatEtape || []
		};
	}

	function lireCoureurs(liste) {
		return liste
			.filter(function (resultat) { return resultat.Coureur; })
			.map(function (resultat) { return lireCoureur(resultat); });
	}

	/** Nom du classement auquel appartient le coureur : son sexe ou sa catégorie. */
	function groupeDuCoureur(coureur) {
		return config.typeClassement === 'Sexe' ? coureur.sexe : coureur.categorie.code;
	}

	/* ------------------------- Cellules communes ------------------------- */

	/** 1 => "1er" ou "1re", 2 => "2e" */
	function ordinal(rang, sexe) {
		if (Number(rang) === 1) {
			return sexe === 'H' ? '1er' : '1re';
		}
		return rang + 'e';
	}

	/** Étiquettes « D2 · 1re » et « F · 1re », affichées dans le classement scratch. */
	function creerRangs(balise, classement, coureur) {
		const rangs = creer(balise, 'rangs' + (coureur.sexe === 'D' ? ' rangs-femme' : ''));
		const sexe = coureur.sexe === 'D' ? 'F' : coureur.sexe;
		[[coureur.categorie.code, classement.PositionCategorie], [sexe, classement.PositionSexe]].forEach(function (paire) {
			if (paire[0] !== '' && paire[1] > 0) {
				rangs.append(creer('span', 'etiquette', paire[0] + ' · ' + ordinal(paire[1], coureur.sexe)));
			}
		});
		return rangs;
	}

	function cellulesTemps(classement) {
		return [
			creer('td', 'temps', formaterTemps(classement[champs.temps])),
			creer('td', 'temps', formaterTemps(classement[champs.ecart]))
		];
	}

	/** Flèche de progression par rapport à la ligne précédente. */
	function celluleProgression(position, precedente) {
		const cellule = creer('td', 'progression');
		if (position > 0 && precedente > 0) {
			if (position < precedente) {
				cellule.append(icone('arrow-up', 'progression-hausse'));
			} else if (position > precedente) {
				cellule.append(icone('arrow-down', 'progression-baisse'));
			} else {
				cellule.append(icone('arrow-right', 'progression-stable'));
			}
		}
		return cellule;
	}

	/* --------------------- Détail d'un coureur (bouton +) --------------------- */

	/**
	 * Tableau de détail.
	 * lignes : [{ nom, classement, heure }]
	 */
	function creerTableauDetail(nomIcone, titre, lignes, coureur, avecProgression) {
		const corps = creer('tbody');
		let precedente = 0;
		lignes.forEach(function (ligne) {
			const position = ligne.classement[champs.position];
			const rangee = creer('tr', '',
				creer('td', 'position', String(position)),
				celluleProgression(position, avecProgression ? precedente : 0),
				creer('td', '', ligne.nom)
			);
			if (ligne.heure !== undefined) {
				rangee.append(creer('td', 'heure', icone('clock-o', 'icone-detail'), ' ' + ligne.heure));
			}
			if (estScratch) {
				rangee.append(creerRangs('td', ligne.classement, coureur));
			}
			rangee.append(...cellulesTemps(ligne.classement));
			corps.append(rangee);
			precedente = position;
		});
		return creer('div', '',
			creer('p', '', icone(nomIcone, 'icone-detail'), ' ' + titre),
			creer('table', 'tableau-detail', corps)
		);
	}

	function estPointDepart(point) {
		return point.NomPointPassage === 'Départ' || Number(point.TypePointPassage) === POINT_DEPART;
	}

	function detailTempsPassage(coureur) {
		// IDEtape 0 : point de passage sans étape attribuée
		const estEtapeAffichee = function (point) {
			return point.IDEtape === config.numEtape || point.IDEtape === 0;
		};
		// Rien à détailler si l'étape n'a qu'un seul point de passage
		if (coureur.tempsPassage.filter(estEtapeAffichee).length < 2) {
			return [];
		}

		const sections = [];
		const depart = coureur.tempsPassage.find(function (point) {
			return estPointDepart(point) && point.IDEtape === config.numEtape;
		});
		if (depart) {
			sections.push(creer('p', '', icone('clock-o', 'icone-detail'), ' Heure de départ : ' + valeur(depart.HeurePassage)));
		}

		// Points de l'étape affichée, plus l'arrivée des autres étapes
		const lignes = coureur.tempsPassage
			.filter(function (point) {
				return !estPointDepart(point) && (estEtapeAffichee(point) || point.NomPointPassage === 'Arrivée');
			})
			.map(function (point) {
				return {
					nom: estEtapeAffichee(point) ? valeur(point.NomPointPassage) : 'étape ' + point.IDEtape,
					classement: point,
					heure: valeur(point.HeurePassage)
				};
			});
		if (lignes.length > 0) {
			sections.push(creerTableauDetail('clock-o', 'Temps de passage', lignes, coureur, true));
		}
		return sections;
	}

	function detailClassementsPassage(coureur) {
		const lignes = coureur.classementsPassage
			.filter(function (point) {
				return !estPointDepart(point) && point.IDEtape === config.numEtape;
			})
			.map(function (point) {
				return { nom: valeur(point.NomPointPassage), classement: point };
			});
		return lignes.length > 1
			? [creerTableauDetail('trophy', 'Classement des points de passage', lignes, coureur, false)]
			: [];
	}

	function detailEtapes(coureur) {
		const lignes = coureur.etapes.map(function (etape) {
			return { nom: valeur(etape.EtapeNom), classement: etape.CLassementScratch };
		});
		return lignes.length > 1
			? [creerTableauDetail('trophy', 'Étapes', lignes, coureur, true)]
			: [];
	}

	function creerDetail(coureur) {
		return config.general
			? detailEtapes(coureur)
			: detailTempsPassage(coureur).concat(detailClassementsPassage(coureur));
	}

	/* ------------------------- Cartes des coureurs ------------------------- */

	function clubEtEquipe(coureur) {
		// Le nom de l'équipe d'un relais est déjà le titre de la carte
		const equipe = coureur.estRelais ? '' : coureur.equipe;
		const simplifier = function (texte) { return texte.replace(/\s/g, '').toUpperCase(); };
		if (coureur.club && equipe && simplifier(coureur.club) !== simplifier(equipe)) {
			return coureur.club + ' / ' + equipe;
		}
		return equipe || coureur.club;
	}

	function creerInfos(coureur) {
		const details = [
			coureur.dossard && 'N° ' + coureur.dossard,
			!coureur.estRelais && coureur.annee,
			coureur.localite,
			clubEtEquipe(coureur)
		].filter(Boolean).join(' · ');

		const infos = creer('div', 'infos',
			creer('div', 'nom', coureur.estRelais ? coureur.equipe : coureur.nom));
		if (coureur.estRelais) {
			infos.append(creer('div', 'membres', coureur.membres.join(', ')));
		}
		infos.append(creer('div', 'precisions', details));
		return infos;
	}

	function creerTemps(classement) {
		const estNul = function (temps) { return /^[0:]*$/.test(temps); };
		const temps = formaterTemps(classement[champs.temps]);
		const ecart = formaterTemps(classement[champs.ecart]);
		const bloc = creer('div', 'chrono', creer('div', 'temps', estNul(temps) ? '–' : temps));
		if (!estNul(ecart)) {
			bloc.append(creer('div', 'ecart', '+ ' + ecart));
		}
		return bloc;
	}

	/** Une carte : la ligne du coureur et, s'il existe, son détail masqué. */
	function creerCarte(coureur, avecPodium) {
		const position = Number(coureur.classement[champs.position]);
		const surPodium = avecPodium && position >= 1 && position <= 3;
		const ligne = creer('div', 'ligne-coureur',
			creer('div', 'position' + (surPodium ? ' medaille medaille-' + position : ''), String(position)),
			creerInfos(coureur)
		);
		if (estScratch) {
			ligne.append(creerRangs('div', coureur.classement, coureur));
		}
		ligne.append(creerTemps(coureur.classement));

		const carte = creer('div', 'groupe carte', ligne);
		carte.dataset.dossard = coureur.dossard;
		const detail = creerDetail(coureur);
		if (detail.length > 0) {
			const bouton = creer('button', 'bouton-detail', icone('chevron-down'));
			bouton.type = 'button';
			bouton.setAttribute('aria-label', 'Détail de ' + (coureur.estRelais ? coureur.equipe : coureur.nom));
			bouton.setAttribute('aria-expanded', 'false');
			ligne.append(bouton);

			const zoneDetail = creer('div', 'detail', ...detail);
			zoneDetail.hidden = true;
			carte.append(zoneDetail);

			ligne.classList.add('cliquable');
			ligne.addEventListener('click', function () {
				zoneDetail.hidden = !zoneDetail.hidden;
				bouton.setAttribute('aria-expanded', String(!zoneDetail.hidden));
			});
		}
		return carte;
	}

	function creerEntete() {
		const entete = creer('div', 'entete-cartes', creer('div', '', 'Rang'), creer('div', '', 'Coureur'));
		if (estScratch) {
			entete.append(creer('div', '', 'Catégorie / sexe'));
		}
		entete.append(creer('div', 'chrono', 'Temps'));
		return entete;
	}

	/** Coureurs à afficher : en Sexe et Catégorie, seulement ceux du groupe choisi. */
	function coureursVisibles(coureurs) {
		return estScratch ? coureurs : coureurs.filter(function (coureur) {
			return groupeDuCoureur(coureur) === config.nomClassement;
		});
	}

	/** « 40 arrivées », « 2 en course » ou « Aucun coureur » */
	function texteNombre(section, coureurs) {
		const nombre = coureurs.length;
		if (nombre === 0) {
			return 'Aucun coureur';
		}
		if (!section.estArrivee) {
			return nombre + (section.enCourse ? ' en course' : ' coureur' + (nombre > 1 ? 's' : ''));
		}
		const seulementFemmes = coureurs.every(function (coureur) { return coureur.sexe === 'D'; });
		return nombre + ' arrivé' + (seulementFemmes ? 'e' : '') + (nombre > 1 ? 's' : '');
	}

	/** Bandeau d'un point de passage : icône, nom et nombre de coureurs. */
	function creerBandeau(section, coureurs) {
		const nom = creer('span', 'nom-point');
		if (!section.estArrivee) {
			nom.append(creer('small', '', 'Dernier passage'));
		}
		nom.append(section.nom);
		return creer('div', 'bandeau-point' + (section.estArrivee ? ' arrivee' : ''),
			creer('span', 'icone-point', icone(section.icone)),
			nom,
			creer('span', 'nombre-point', texteNombre(section, coureurs)));
	}

	/** Une section : le bandeau du point de passage (sauf au classement général) puis les coureurs. */
	function afficherSection(section) {
		const coureurs = coureursVisibles(section.coureurs);
		const bloc = creer('section', 'point-passage');
		const bandeau = section.nom ? creerBandeau(section, coureurs) : '';
		if (coureurs.length === 0) {
			bloc.append(bandeau || creer('p', 'resultats-message', 'Aucun coureur'));
		} else {
			// Le bandeau et les titres de colonnes restent visibles ensemble pendant le défilement
			const tete = creer('div', 'tete-cartes', bandeau, creerEntete());
			const liste = creer('div', 'liste-resultats cartes' + (estScratch ? ' avec-rangs' : ''), tete);
			coureurs.forEach(function (coureur) {
				liste.append(creerCarte(coureur, section.estArrivee));
			});
			bloc.append(liste);
		}
		zoneResultats.append(bloc);
	}

	/** Sexes et catégories présents : [{ code, nom, annees, nombre, sexe }], les plus jeunes d'abord. */
	function lireGroupes(coureurs) {
		const groupes = new Map();
		coureurs.forEach(function (coureur) {
			const code = groupeDuCoureur(coureur);
			if (code === '') {
				return;
			}
			if (!groupes.has(code)) {
				const parSexe = config.typeClassement === 'Sexe';
				groupes.set(code, {
					code: code,
					nom: parSexe ? (code === 'H' ? 'Hommes' : 'Femmes') : coureur.categorie.nom || code,
					annees: parSexe ? '' : coureur.categorie.annees,
					nombre: 0,
					femmes: 0,
					hommes: 0
				});
			}
			const groupe = groupes.get(code);
			groupe.nombre++;
			groupe.femmes += coureur.sexe === 'D' ? 1 : 0;
			groupe.hommes += coureur.sexe === 'H' ? 1 : 0;
		});
		// Mixte seulement s'il y a vraiment les deux : une erreur de saisie ne doit pas déplacer une catégorie
		groupes.forEach(function (groupe) {
			const seuil = groupe.nombre * 0.9;
			groupe.sexe = groupe.femmes >= seuil ? 'D' : groupe.hommes >= seuil ? 'H' : '';
		});
		return [...groupes.values()].sort(function (a, b) {
			return b.annees.localeCompare(a.annees) || a.code.localeCompare(b.code, 'fr', { numeric: true });
		});
	}

	function creerBoutonGroupe(groupe) {
		const selectionne = groupe.code === config.nomClassement;
		const bouton = creer('button', 'bouton-groupe' + (selectionne ? ' actif' : ''),
			creer('span', 'nom-groupe', groupe.nom),
			creer('span', 'annees-groupe', groupe.annees),
			creer('span', 'nombre-groupe', String(groupe.nombre)));
		bouton.type = 'button';
		bouton.title = groupe.nombre + ' coureur' + (groupe.nombre > 1 ? 's' : '');
		bouton.setAttribute('aria-pressed', String(selectionne));
		bouton.addEventListener('click', function () {
			envoyer({ NomClassement: groupe.code });
		});
		return bouton;
	}

	/** Sous-menu : femmes à gauche, hommes à droite, catégories mixtes en dessous. */
	function afficherBoutonsGroupes(coureurs) {
		const groupes = estScratch ? [] : lireGroupes(coureurs);
		if (groupes.length === 0) {
			return;
		}
		if (groupes.length === 1) {
			config.nomClassement = groupes[0].code; // rien à choisir : le classement s'affiche directement
		}
		const parSexe = config.typeClassement === 'Sexe';
		const conteneur = document.getElementById('NomClassement');
		if (!groupes.some(function (groupe) { return groupe.code === config.nomClassement; })) {
			conteneur.append(creer('div', 'invite-groupes', parSexe ? 'Choisis un classement' : 'Choisis une catégorie'));
		}
		[['D', 'groupes-femmes', 'Femmes', 'female'], ['H', 'groupes-hommes', 'Hommes', 'male'], ['', 'groupes-mixtes', 'Mixte', 'users']].forEach(function (colonne) {
			const liste = groupes.filter(function (groupe) {
				return groupe.sexe === colonne[0];
			});
			if (liste.length === 0) {
				return;
			}
			const bloc = creer('div', 'groupes ' + colonne[1]);
			if (!parSexe) {
				bloc.append(creer('div', 'titre-groupes', icone(colonne[3]), ' ' + colonne[2]));
			}
			bloc.append(...liste.map(creerBoutonGroupe));
			conteneur.append(bloc);
		});
	}

	/** Du dernier point de passage au premier : les arrivés, puis ceux encore en course. */
	function sectionsLive(donnees) {
		const points = donnees.ListLivePointDePassage.filter(function (point) {
			return point.NameDepart === config.depart;
		});
		const sections = [];
		for (let i = points.length - 1; i >= 0; i--) {
			const estDernier = i === points.length - 1;
			const estArrivee = estDernier && points[i].EType === POINT_ARRIVEE;
			const estDepart = points[i].EType === POINT_DEPART;
			sections.push({
				nom: valeur(points[i].Name) || (estArrivee ? 'Arrivée' : estDepart ? 'Départ' : 'Point de passage'),
				icone: estArrivee ? 'flag' : estDepart ? 'play' : 'map-marker',
				// Podium à l'arrivée seulement : pas de médaille pour ceux encore en course
				estArrivee: estArrivee,
				enCourse: !estDernier,
				coureurs: lireCoureurs(estDernier ? points[i].ListCoureursArrivee : points[i + 1].ListCoureursRestant)
			});
		}
		return sections;
	}

	function afficherLive(donnees) {
		const sections = sectionsLive(donnees);
		afficherBoutonsGroupes([].concat(...sections.map(function (section) { return section.coureurs; })));
		// Une fois tout le monde arrivé, les points de passage vides n'apportent plus rien
		const arrivee = sections.find(function (section) { return section.estArrivee; });
		const tousArrives = arrivee !== undefined && coureursVisibles(arrivee.coureurs).length > 0
			&& sections.every(function (section) { return section === arrivee || coureursVisibles(section.coureurs).length === 0; });
		(tousArrives ? [arrivee] : sections).forEach(afficherSection);
	}

	function afficherGeneral(donnees) {
		const coureurs = lireCoureurs(donnees);
		afficherBoutonsGroupes(coureurs);
		afficherSection({ nom: '', estArrivee: true, coureurs: coureurs });
	}

	/* --------------------------------- PDF --------------------------------- */

	function ligneCoureurPdf(coureur, avecPodium) {
		const classement = coureur.classement;
		const position = Number(classement[champs.position]);
		const zeroVide = function (temps) { return /^[0:]*$/.test(temps) ? '' : temps; };
		const cellules = [
			String(position),
			coureur.dossard,
			coureur.estRelais ? coureur.equipe + '\n' + coureur.membres.join(', ') : coureur.nom,
			coureur.estRelais ? '' : coureur.annee,
			coureur.localite,
			clubEtEquipe(coureur)
		];
		if (estScratch) {
			const rang = function (nom, valeurRang) {
				return nom !== '' && valeurRang > 0 ? nom + ' · ' + ordinal(valeurRang, coureur.sexe) : '';
			};
			cellules.push(
				rang(coureur.categorie.code, classement.PositionCategorie),
				rang(coureur.sexe === 'D' ? 'F' : coureur.sexe, classement.PositionSexe)
			);
		}
		cellules.push(
			zeroVide(formaterTemps(classement[champs.temps])),
			zeroVide(formaterTemps(classement[champs.ecart]))
		);
		return { cellules: cellules, style: avecPodium && position >= 1 && position <= 3 ? 'podium' : undefined };
	}

	/** « Arrivée (40 arrivées) » ou « Dernier passage : Km 10 (2 en course) » */
	function titrePdf(section, coureurs) {
		return (section.estArrivee ? '' : 'Dernier passage : ') + section.nom + ' (' + texteNombre(section, coureurs) + ')';
	}

	/** Sections du PDF : une par point de passage et, en Sexe ou Catégorie, une par groupe. */
	function sectionsPdf() {
		const entetes = ['Rang', 'Dos.', 'Nom', 'Année', 'Localité', 'Club / équipe']
			.concat(estScratch ? ['Catégorie', 'Sexe'] : [], ['Temps', 'Écart']);
		const sources = config.general
			? [{ nom: '', estArrivee: true, coureurs: lireCoureurs(config.resultats) }]
			: sectionsLive(config.resultats);

		const sections = [];
		const ajouter = function (source, coureurs, nomGroupe) {
			if (coureurs.length > 0) {
				sections.push({
					titre: [nomGroupe, source.nom && titrePdf(source, coureurs)].filter(Boolean).join(' - '),
					entetes: entetes,
					lignes: coureurs.map(function (coureur) { return ligneCoureurPdf(coureur, source.estArrivee); })
				});
			}
		};
		sources.forEach(function (source) {
			if (estScratch) {
				ajouter(source, source.coureurs, '');
				return;
			}
			// Sans groupe choisi à l'écran, le PDF les contient tous
			const groupes = config.nomClassement
				? [config.nomClassement]
				: [...new Set(source.coureurs.map(groupeDuCoureur))].filter(Boolean).sort();
			groupes.forEach(function (groupe) {
				const coureurs = source.coureurs.filter(function (coureur) { return groupeDuCoureur(coureur) === groupe; });
				if (coureurs.length > 0) {
					ajouter(source, coureurs, config.typeClassement === 'Sexe'
						? (groupe === 'H' ? 'Hommes' : 'Femmes')
						: coureurs[0].categorie.libelle);
				}
			});
		});
		return sections;
	}

	/** Classement spécial (équipes, duos…) : repris du tableau affiché par PHP. */
	function sectionsPdfEquipes() {
		const textes = function (elements) {
			return Array.prototype.map.call(elements, function (element) { return element.textContent.trim(); });
		};
		const tableau = zoneResultats.querySelector('.tableau-equipes');
		return [{
			titre: '',
			entetes: textes(tableau.querySelectorAll('th')),
			lignes: Array.prototype.map.call(tableau.querySelectorAll('tbody tr'), function (rangee) {
				return { cellules: textes(rangee.cells), style: rangee.className === 'ligne-equipe' ? 'equipe' : 'membre' };
			})
		}];
	}

	async function telechargerPdf(bouton) {
		bouton.disabled = true;
		try {
			const estSpecial = config.typeClassement.startsWith('File');
			const sections = estSpecial ? sectionsPdfEquipes() : sectionsPdf();
			const groupe = { H: 'Hommes', D: 'Femmes' }[config.nomClassement] || config.nomClassement;
			const nomFichier = ['Resultats', config.titres.course].concat(config.titres.details, estSpecial || estScratch ? [] : groupe || [])
				.join('_').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^A-Za-z0-9_]+/g, '-');
			await window.ResultatsPdf.telecharger({
				logos: config.logosPdf || [],
				titre: config.titres.course,
				sousTitres: config.titres.details,
				fichier: nomFichier + '.pdf',
				sections: sections
			});
		} catch (erreur) {
			console.error('Création du PDF impossible', erreur);
			afficherMessage("Le PDF n'a pas pu être créé. Vérifie ta connexion et réessaie.");
		} finally {
			bouton.disabled = false;
		}
	}

	/* ------------------------------ Graphique ------------------------------ */

	/** Profil du parcours, dessiné par maps.js. */
	function afficherGraphique(donnees) {
		if (!config.urlGpx) {
			return;
		}
		const liste = config.pointsPassage || [];
		// maps.js attend { Name, Distance } ; un point sans distance ne peut pas être placé
		const points = liste
			.map(function (point) {
				return {
					Name: valeur(point.Name) || valeur(point.Nom),
					Distance: parseFloat(valeur(point.Distance).replace(',', '.'))
				};
			})
			.filter(function (point) { return Number.isFinite(point.Distance); });

		funReadGPXFileResult('ViewGraphique', config.urlGpx,
			{ ListPointPassage: { ListItem: points } },
			{ info: donnees || undefined });
	}

	/* ------------------------------ Recherche ------------------------------ */

	/** Garde les groupes dont le texte contient tous les mots saisis. */
	function rechercher(saisie) {
		const mots = normaliserTexte(saisie).split(/\s+/).filter(Boolean);
		let personneTrouvee = false;
		zoneResultats.querySelectorAll('.liste-resultats').forEach(function (liste) {
			let trouve = false;
			liste.querySelectorAll('.groupe').forEach(function (groupe) {
				if (groupe.texteRecherche === undefined) {
					// Cartes : nom, membres, dossard, club… ; classements spéciaux : toutes les cellules
					const textes = groupe.querySelectorAll('.infos > div, .ligne-equipe > td, .ligne-membre > td');
					groupe.texteRecherche = normaliserTexte(
						Array.prototype.map.call(textes, function (element) { return element.textContent; }).join(' ')
					);
				}
				const visible = mots.every(function (mot) { return groupe.texteRecherche.includes(mot); });
				groupe.hidden = !visible;
				trouve = trouve || visible;
			});
			liste.hidden = !trouve;
			personneTrouvee = personneTrouvee || trouve;
		});
		// Pendant une recherche, seuls les points de passage où quelqu'un est trouvé restent affichés
		zoneResultats.querySelectorAll('.point-passage').forEach(function (bloc) {
			bloc.hidden = mots.length > 0 && !bloc.querySelector('.liste-resultats:not([hidden])');
		});
		const rienTrouve = mots.length > 0 && !personneTrouvee;
		document.getElementById('AucunePersonne').hidden = !rienTrouve;
		zoneResultats.hidden = rienTrouve;
	}

	/* ------------------------------ Démarrage ------------------------------ */

	/** Fenêtres pop-up du parcours, du départ et de l'étape, dans cet ordre. */
	function brancherChoix() {
		// Changer un niveau remet à zéro ceux qui en dépendent
		const remisesAZero = {
			Parcours: { Depart: 0, Etape: 0, NomClassement: '' },
			Depart: { Etape: 0, NomClassement: '' },
			Etape: {}
		};
		const fenetres = Array.from(document.querySelectorAll('.fenetre-choix'));
		const estChoisi = function (fenetre) { return fenetre.dataset.selection !== '0'; };

		function ouvrir(fenetre) {
			fenetres.forEach(function (autre) { if (autre.open) { autre.close(); } });
			if (fenetre) {
				fenetre.showModal();
			}
		}

		fenetres.forEach(function (fenetre, position) {
			fenetre.addEventListener('click', function (evenement) {
				const bouton = evenement.target.closest('button');
				if (evenement.target === fenetre || (bouton && 'fermer' in bouton.dataset)) {
					fenetre.close(); // croix, ou clic à côté de la fenêtre
				} else if (bouton && 'retour' in bouton.dataset) {
					ouvrir(fenetres[position - 1]);
				} else if (bouton && bouton.classList.contains('actif')) {
					ouvrir(fenetres[position + 1]); // même choix : on passe au suivant sans rien effacer
				} else if (bouton) {
					const nom = fenetre.dataset.choix;
					envoyer(Object.assign({ [nom]: bouton.dataset.valeur }, remisesAZero[nom]));
				}
			});
		});

		document.querySelectorAll('[data-ouvrir]').forEach(function (bouton, position) {
			bouton.addEventListener('click', function () { ouvrir(fenetres[position]); });
		});

		// Retour dans la page : rouvre le dernier choix fait
		const retour = document.getElementById('RetourChoix');
		if (retour) {
			retour.addEventListener('click', function () { ouvrir(fenetres.filter(estChoisi).pop()); });
		}

		// Le prochain choix s'ouvre tout seul, sauf à l'arrivée sur le site d'un client
		const suivante = fenetres.find(function (fenetre) { return !estChoisi(fenetre); });
		if (suivante && !(config.integre && !fenetres.some(estChoisi))) {
			ouvrir(suivante);
		}
	}

	function brancherEvenements() {
		brancherChoix();

		document.querySelectorAll('[data-type-classement]').forEach(function (bouton) {
			bouton.addEventListener('click', function () {
				envoyer({ TypeClassement: bouton.dataset.typeClassement, NomClassement: '' });
			});
		});

		const champRecherche = document.getElementById('InputSearch');
		if (champRecherche) {
			champRecherche.addEventListener('input', function () { rechercher(champRecherche.value); });
		}

		const boutonPdf = document.getElementById('BoutonPdf');
		if (boutonPdf) {
			boutonPdf.addEventListener('click', function () { telechargerPdf(boutonPdf); });
		}

		const boutonHaut = document.getElementById('GoToTop');
		window.addEventListener('scroll', function () {
			boutonHaut.style.visibility = window.scrollY > 50 ? 'visible' : 'hidden';
		});
	}

	function afficherResultats() {
		// Déjà filtrés par PHP : aucune donnée personnelle non publique
		const donnees = config.resultats;
		if (config.erreurLecture) {
			afficherMessage('Les résultats ne peuvent pas être chargés pour le moment.');
		}

		// Un classement spécial (CSV) est déjà affiché par PHP
		if (donnees && !config.typeClassement.startsWith('File')) {
			if (config.general) {
				afficherGeneral(donnees);
			} else {
				afficherLive(donnees);
			}
		}
		cacherSansChoix();
		// En direct, le graphique attend les premières données
		if (donnees || !config.urlApi) {
			afficherGraphique(donnees);
		}
	}

	/** Remplace les résultats affichés (page en direct) en gardant la recherche et les détails ouverts. */
	function actualiser(donnees) {
		const premiereFois = !config.resultats;
		const ouverts = new Set(Array.prototype.map.call(
			zoneResultats.querySelectorAll('.detail:not([hidden])'),
			function (detail) { return detail.parentElement.dataset.dossard; }
		));
		config.resultats = donnees;
		zoneResultats.replaceChildren();
		zoneResultats.hidden = false;
		document.getElementById('NomClassement').replaceChildren();
		document.getElementById('FilterDepart').hidden = false;

		if (config.general) {
			afficherGeneral(donnees);
		} else {
			afficherLive(donnees);
		}
		zoneResultats.querySelectorAll('.carte').forEach(function (carte) {
			if (ouverts.has(carte.dataset.dossard) && carte.querySelector('.detail')) {
				carte.querySelector('.ligne-coureur').click();
			}
		});
		const recherche = document.getElementById('InputSearch').value;
		if (recherche !== '') {
			rechercher(recherche);
		}
		cacherSansChoix();
		if (premiereFois) {
			afficherGraphique(donnees);
		}
	}

	/** Tant qu'aucun sexe ou catégorie n'est choisi : ni recherche, ni PDF, ni points de passage. */
	function cacherSansChoix() {
		if (estScratch || document.querySelector('.bouton-groupe.actif')) {
			return;
		}
		const barre = document.getElementById('FilterDepart');
		if (barre) {
			barre.hidden = true;
		}
		// Sans aucun coureur il n'y a rien à choisir : « Aucun coureur » reste affiché
		zoneResultats.hidden = document.querySelector('.bouton-groupe') !== null;
	}

	window.Resultats = { actualiser: actualiser }; // utilisé par resultats-live.js
	brancherEvenements();
	afficherResultats();
})();
