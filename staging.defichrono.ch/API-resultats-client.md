# Afficher les résultats Défi Chrono sur votre site

Deux possibilités :

1. **Page intégrée** : une ligne à coller, rien à programmer. C'est la solution conseillée.
2. **API** : vous lisez les données et créez votre propre affichage.

Aucun jeton n'est nécessaire.

## 1. Page intégrée

```html
<iframe src="https://staging.defichrono.ch/pages/resultats-integration.php?IdRace=1"
        title="Résultats" style="width:100%; height:900px; border:0"></iframe>
```

| Paramètre | Signification |
|-----------|---------------|
| `IdRace` | Numéro de la course, donné par Défi Chrono (obligatoire) |
| `Parcours` | Position du parcours dans la liste, à partir de 1 |
| `Depart` | Position du départ dans la liste, à partir de 1 |
| `Etape` | Numéro de l'étape, `99` pour le classement général |
| `TypeClassement` | `Scratch`, `Sexe` ou `Categorie` |

Sans `Parcours`, `Depart` ou `Etape`, le visiteur choisit lui-même dans les listes de la page.
Les classements Scratch, Hommes / Femmes et Catégorie se mettent à jour tout seuls toutes les 15 secondes.

## 2. API

```
GET https://staging.defichrono.ch/api/api-resultats-live.php?course=…&parcours=…&depart=…&etape=…
```

| Paramètre | Signification |
|-----------|---------------|
| `course` | Nom de la course suivi de l'année, par exemple `BCJ Challenge2026` |
| `parcours` | Par exemple `1 Course à pied` |
| `depart` | Par exemple `1 Course à pied` |
| `etape` | Numéro de l'étape, `99` pour le classement général |
| `version` | Facultatif : la dernière version reçue, pour ne recharger que les nouveautés |

Les noms exacts sont donnés par Défi Chrono. Ils doivent être encodés dans l'URL (`encodeURIComponent` ou `URLSearchParams` en JavaScript, `http_build_query` en PHP).

### Réponse

```json
{
  "success": true,
  "data": {
    "version": "87805244d1043b93e1977872b8d48633",
    "date": 1798750283,
    "resultats": { "ListLivePointDePassage": [] }
  }
}
```

- `version` : vide tant qu'il n'y a pas de résultats.
- `date` : heure des derniers résultats, en secondes depuis 1970.
- `resultats` : `null` s'il n'y a pas encore de résultats, ou si rien n'a changé depuis la `version` envoyée.

Pour une étape, `ListLivePointDePassage` contient un élément par point de passage. Celui dont `EType` vaut `2` est l'arrivée. Sa liste `ListCoureursArrivee` contient les coureurs arrivés :

| Champ | Signification |
|-------|---------------|
| `Coureur.NumeroDossard`, `Coureur.Nom`, `Coureur.Prenom` | Dossard et nom |
| `Coureur.AnneeNaissance`, `Coureur.localite`, `Coureur.Club`, `Coureur.NomEquipe` | Informations du coureur |
| `Coureur.Sexe`, `Coureur.NumCategorie`, `Coureur.NomCategorie` | Sexe (`H` ou `D`) et catégorie |
| `CLassementScratch.Position`, `.PositionSexe`, `.PositionCategorie` | Rangs |
| `CLassementScratch.Temps`, `.TempsCat` | Temps, par exemple `00:49:41.5400000` |
| `CLassementScratch.Ecart`, `.EcartSexe`, `.EcartCategorie` | Écarts avec le premier |

`CLassementScratch` s'écrit bien avec deux majuscules au début. Pour le classement général (`etape=99`), `resultats` a une autre structure : une liste de coureurs, avec `ListResultatEtape` pour le détail des étapes.

### Erreurs

En cas d'erreur, `success` vaut `false` et `error` contient le message.

| Code | Signification |
|------|---------------|
| 400 | Étape invalide |
| 404 | Course, parcours ou départ introuvable |
| 503 | Résultats momentanément illisibles, réessayer |

### Exemple complet en JavaScript

```html
<table>
  <thead><tr><th>Rang</th><th>Nom</th><th>Catégorie</th><th>Temps</th></tr></thead>
  <tbody id="resultats"></tbody>
</table>

<script>
const adresse = 'https://staging.defichrono.ch/api/api-resultats-live.php?' + new URLSearchParams({
  course: 'BCJ Challenge2026',
  parcours: '1 Course à pied',
  depart: '1 Course à pied',
  etape: 1
});
let version = '';

async function actualiser() {
  try {
    const reponse = await fetch(adresse + '&version=' + version);
    const contenu = await reponse.json();
    if (!contenu.success) throw new Error(contenu.error);
    if (contenu.data.resultats) {
      afficher(contenu.data.resultats);
      version = contenu.data.version;
    }
  } catch (erreur) {
    console.error('Résultats indisponibles', erreur);
  }
  setTimeout(actualiser, 15000);
}

function afficher(resultats) {
  const arrivee = resultats.ListLivePointDePassage.find(point => point.EType === 2);
  const coureurs = arrivee ? arrivee.ListCoureursArrivee : [];
  const lignes = [...coureurs]
    .sort((a, b) => a.CLassementScratch.Position - b.CLassementScratch.Position)
    .map(ligne => {
      const tr = document.createElement('tr');
      const c = ligne.Coureur;
      const temps = ligne.CLassementScratch.Temps.split('.')[0];
      for (const texte of [ligne.CLassementScratch.Position, c.Prenom + ' ' + c.Nom, c.NomCategorie, temps]) {
        // textContent, et non innerHTML : un nom ne peut pas contenir de code
        tr.insertCell().textContent = texte;
      }
      return tr;
    });
  document.getElementById('resultats').replaceChildren(...lignes);
}

actualiser();
</script>
```

## Bon usage

- La page intégrée s'adapte aux téléphones ; la hauteur de 900 px peut être changée.
- Une demande toutes les 15 secondes au maximum par visiteur, toujours avec `version`.
- Si vous lisez l'API depuis votre serveur, gardez la réponse 15 secondes au lieu de la redemander pour chaque visiteur.
- Les résultats contiennent des noms de personnes. Utilisez-les uniquement pour afficher les résultats de la course, et retirez une personne si elle le demande.
