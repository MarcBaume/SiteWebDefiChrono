<?php
/**
 * Résultats en direct d'une étape.
 *
 *   POST  L'application Chrono envoie le contenu de ResultatsV2.json, compressé en gzip ou non
 *         (jeton API obligatoire).
 *   GET   La page resultats-live.php lit les résultats, sans les données personnelles.
 *
 * Paramètres de l'URL : course, parcours, depart (noms des dossiers), etape (99 = classement général).
 * Le fichier est enregistré au même endroit que par FTP : resultats.php et l'import le lisent aussi.
 */
ini_set('display_errors', '0');
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/../includes/resultats-fonctions.php';

const TAILLE_MAXIMALE = 20 * 1024 * 1024;

/** Dossier existant portant exactement ce nom ; jamais un chemin venu de l'URL. */
function dossierDemande(string $parent, string $parametre): string
{
    $nom = parametreTexte($parametre);
    if (!in_array($nom, listerDossiers($parent), true)) {
        jsonResponse(false, null, "Dossier introuvable : $parametre", 404);
    }
    return "$parent/$nom";
}

/** Emplacement du fichier, dans le même ordre que pages/resultats.php ; le premier sert à l'enregistrement. */
function emplacementsResultats(string $cheminDepart, int $etape): array
{
    return $etape === ETAPE_GENERAL
        ? ["$cheminDepart/General/ResultatWeb/ResultatsGeneral.json"]
        : ["$cheminDepart/Etape$etape/ResultatsV2.json", "$cheminDepart/Etape$etape/ResultatWeb/ResultatsV2.json"];
}

/** Envoi des résultats par l'application Chrono. */
function recevoirResultats(string $fichier, bool $general): never
{
    $contenu = (string) file_get_contents('php://input', false, null, 0, TAILLE_MAXIMALE + 1);
    if (strlen($contenu) > TAILLE_MAXIMALE) {
        jsonResponse(false, null, 'Résultats trop volumineux', 413);
    }
    // Envoi compressé, reconnu à ses deux premiers octets ; la taille décompressée est limitée aussi
    if (str_starts_with($contenu, "\x1F\x8B")) {
        $contenu = @gzdecode($contenu, TAILLE_MAXIMALE);
        if ($contenu === false) {
            jsonResponse(false, null, 'Envoi compressé illisible ou trop volumineux', 400);
        }
    }
    $contenu = preg_replace('/^\xEF\xBB\xBF/', '', $contenu);
    $donnees = json_decode($contenu, true);
    $valide  = is_array($donnees) && ($general
        ? $donnees !== [] && array_is_list($donnees)
        : is_array($donnees['ListLivePointDePassage'] ?? null));
    if (!$valide) {
        jsonResponse(false, null, 'JSON de résultats invalide', 400);
    }

    $dossier = dirname($fichier);
    if (!is_dir($dossier) && !@mkdir($dossier, 0755, true) && !is_dir($dossier)) {
        error_log("Résultats en direct : création impossible de $dossier");
        jsonResponse(false, null, 'Enregistrement impossible', 500);
    }
    // Écriture puis renommage : un visiteur ne lit jamais un fichier à moitié écrit.
    // L'extension .json est évitée, et le nom commence par un point.
    $temporaire = $dossier . '/.' . bin2hex(random_bytes(8)) . '.tmp';
    if (@file_put_contents($temporaire, $contenu) !== strlen($contenu) || !@rename($temporaire, $fichier)) {
        @unlink($temporaire);
        error_log("Résultats en direct : écriture impossible de $fichier");
        jsonResponse(false, null, 'Enregistrement impossible', 500);
    }
    // Prête avant la première demande des visiteurs
    try {
        reponsePublique($fichier, $general, versionFichier($fichier));
    } catch (Throwable $e) {
        error_log('Résultats en direct : ' . $e->getMessage());
    }
    jsonResponse(true, ['octets' => strlen($contenu)], '', 201);
}

/** Version d'un fichier de résultats : change à chaque envoi, par l'API ou par FTP. */
function versionFichier(string $fichier): string
{
    clearstatcache(true, $fichier);
    return md5($fichier . '|' . filemtime($fichier) . '|' . filesize($fichier) . '|' . fileinode($fichier));
}

/**
 * Réponse publique complète, compressée en gzip ; null si le fichier est illisible.
 * Elle n'est préparée qu'une fois par version puis relue par tous les visiteurs.
 */
function reponsePublique(string $fichier, bool $general, string $version): ?string
{
    $cache   = sys_get_temp_dir() . '/defichrono-live';
    $prefixe = $cache . '/' . md5($fichier) . '-';
    $prete   = $prefixe . $version . '.gz';
    $contenu = @file_get_contents($prete);
    if ($contenu !== false) {
        return $contenu;
    }

    // Un seul visiteur prépare la réponse, les autres attendent son résultat
    is_dir($cache) || @mkdir($cache, 0700, true);
    $verrou = @fopen($prefixe . 'verrou', 'c');
    if ($verrou && flock($verrou, LOCK_EX)) {
        $contenu = @file_get_contents($prete);
        if ($contenu !== false) {
            return $contenu;
        }
    }

    $resultats = lireResultatsPublics($fichier, $general);
    if ($resultats === null) {
        return null;
    }
    $contenu = gzencode(json_encode(
        ['success' => true, 'data' => ['version' => $version, 'date' => (int) filemtime($fichier), 'resultats' => $resultats]],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
    ), 6);

    // Sans dossier temporaire utilisable, la réponse est simplement recalculée à chaque fois
    $temporaire = $prefixe . bin2hex(random_bytes(8)) . '.tmp';
    if ($verrou && @file_put_contents($temporaire, $contenu) === strlen($contenu)) {
        foreach (glob($prefixe . '*.gz') ?: [] as $ancienne) {
            @unlink($ancienne);
        }
        @rename($temporaire, $prete);
    }
    return $contenu;
}

/** Lecture par la page : « resultats » vaut null si la version connue du navigateur est encore bonne. */
function envoyerResultats(array $emplacements, bool $general): never
{
    header('Cache-Control: no-store');
    foreach ($emplacements as $fichier) {
        if (!is_file($fichier)) {
            continue;
        }
        $version = versionFichier($fichier);
        if (parametreTexte('version') === $version) {
            jsonResponse(true, ['version' => $version, 'date' => (int) filemtime($fichier), 'resultats' => null]);
        }
        $contenu = reponsePublique($fichier, $general, $version);
        if ($contenu === null) {
            jsonResponse(false, null, 'Résultats illisibles', 503);
        }
        ini_set('zlib.output_compression', '0'); // déjà compressé
        header('Content-Type: application/json; charset=utf-8');
        header('Vary: Accept-Encoding');
        if (str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip')) {
            header('Content-Encoding: gzip');
        } else {
            $contenu = gzdecode($contenu);
        }
        echo $contenu;
        exit;
    }
    // Pas encore de résultats : ce n'est pas une erreur
    jsonResponse(true, ['version' => '', 'date' => null, 'resultats' => null]);
}

$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($methode, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    jsonResponse(false, null, 'Méthode non autorisée', 405);
}
if ($methode === 'POST') {
    // Le jeton est contrôlé avant toute autre chose
    require_once __DIR__ . '/../includes/MysqlConnect.php';
    require_once __DIR__ . '/check_api_token.php';
}

if ($methode === 'GET') {
    // Lecture publique, aussi depuis le site d'un client ; l'envoi n'est pas ouvert aux autres sites
    header('Access-Control-Allow-Origin: *');
}

$etape = parametreEntier('etape');
if ($etape < 1 || $etape > ETAPE_GENERAL) {
    jsonResponse(false, null, 'Étape invalide', 400);
}
$cheminDepart = dossierDemande(dossierDemande(dossierDemande(__DIR__ . '/../courses', 'course'), 'parcours'), 'depart');
$emplacements = emplacementsResultats($cheminDepart, $etape);

if ($methode === 'POST') {
    recevoirResultats($emplacements[0], $etape === ETAPE_GENERAL);
}
envoyerResultats($emplacements, $etape === ETAPE_GENERAL);
