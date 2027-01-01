# Résultats en direct par l'API

La page `pages/resultats-live.php?IdRace=…` affiche les résultats envoyés par l'application Chrono et se met à jour toutes les 15 secondes.

## Envoyer (application Chrono)

`POST /api/api-resultats-live.php?course=…&parcours=…&depart=…&etape=…`

- En-tête `Authorization: Bearer <jeton>`. Le jeton est contrôlé dans la table `api_tokens`.
- `course`, `parcours`, `depart` : noms exacts des dossiers sous `courses/`, par exemple `BCJ Challenge2026`, `1 Course à pied`, `1 Course à pied`. Ces dossiers doivent déjà exister.
- `etape` : numéro de l'étape, ou `99` pour le classement général.
- Corps : le contenu de `ResultatsV2.json` (ou `ResultatsGeneral.json` pour 99), de préférence compressé en gzip. 20 Mo au maximum une fois décompressé.

Le fichier est enregistré au même endroit que par FTP. `resultats.php` et l'import dans la base le lisent donc aussi.

| Code | Signification |
|------|---------------|
| 201 | Résultats enregistrés |
| 400 | Étape invalide, JSON invalide ou envoi compressé illisible |
| 401 | Jeton absent, faux ou désactivé |
| 404 | Course, parcours ou départ introuvable |
| 413 | Envoi trop volumineux |
| 500 | Écriture impossible sur le serveur |

## Lire (page web)

`GET` avec les mêmes paramètres, sans jeton. La réponse ne contient que les champs publics de `champsPublics()` (`includes/resultats-fonctions.php`). Avec `&version=…`, `resultats` vaut `null` si rien n'a changé.

## Code C# (.NET Framework 4.8)

Ajouter la référence `System.Net.Http` au projet, puis cette classe :

```csharp
using System;
using System.IO;
using System.IO.Compression;
using System.Net.Http;
using System.Net.Http.Headers;
using System.Threading.Tasks;

/// <summary>Envoie les résultats d'une étape à l'API du site Défi Chrono.</summary>
public static class ClassApiResultats
{
    // Un seul client pour toute la durée de vie de l'application
    private static readonly HttpClient client = new HttpClient { Timeout = TimeSpan.FromSeconds(30) };

    /// <param name="urlSite">Par exemple https://staging.defichrono.ch</param>
    /// <param name="jeton">Jeton API : à lire dans les réglages, jamais écrit dans le code</param>
    /// <param name="course">Nom du dossier de la course, année comprise</param>
    /// <param name="etape">Numéro de l'étape, 99 pour le classement général</param>
    public static async Task EnvoyerAsync(string urlSite, string jeton, string course, string parcours,
        string depart, int etape, string fichierJson)
    {
        string url = urlSite.TrimEnd('/') + "/api/api-resultats-live.php"
            + "?course=" + Uri.EscapeDataString(course)
            + "&parcours=" + Uri.EscapeDataString(parcours)
            + "&depart=" + Uri.EscapeDataString(depart)
            + "&etape=" + etape;

        using (var requete = new HttpRequestMessage(HttpMethod.Post, url))
        {
            requete.Headers.Authorization = new AuthenticationHeaderValue("Bearer", jeton);
            requete.Content = new ByteArrayContent(Compresser(File.ReadAllBytes(fichierJson)));
            requete.Content.Headers.ContentType = new MediaTypeHeaderValue("application/json");

            using (HttpResponseMessage reponse = await client.SendAsync(requete).ConfigureAwait(false))
            {
                if (!reponse.IsSuccessStatusCode)
                {
                    string detail = await reponse.Content.ReadAsStringAsync().ConfigureAwait(false);
                    throw new HttpRequestException("API résultats, erreur " + (int)reponse.StatusCode + " : " + detail);
                }
            }
        }
    }

    private static byte[] Compresser(byte[] donnees)
    {
        using (var sortie = new MemoryStream())
        {
            using (var gzip = new GZipStream(sortie, CompressionLevel.Optimal))
            {
                gzip.Write(donnees, 0, donnees.Length);
            }
            return sortie.ToArray();
        }
    }
}
```

Appel à la fin de `funWebThread()` dans `ClassEtape.cs`, à la place de l'envoi FTP :

```csharp
ClassApiResultats.EnvoyerAsync("https://staging.defichrono.ch", jeton,
    Depart.Parcours.Course.NomCourse.Value,
    Depart.Parcours.ID.Value + " " + Depart.Parcours.Nom.Value,
    Depart.ID.Value + " " + Depart.Nom.Value,
    int.Parse(ID.Value),
    PathDirFileJson + "\\" + NameFileJson).GetAwaiter().GetResult();
```

Entourer cet appel d'un `try / catch` : une coupure réseau ne doit pas arrêter le chronométrage.

## Beaucoup de visiteurs

À la réception, l'API prépare une seule fois la réponse publique compressée (dossier temporaire `defichrono-live`). Tous les visiteurs reçoivent ensuite cette même copie. Tant que rien n'a changé, la réponse ne contient que la version.
