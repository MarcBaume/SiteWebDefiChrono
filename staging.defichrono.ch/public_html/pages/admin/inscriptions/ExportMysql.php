<?php
require_once __DIR__ . "/../../../includes/member-guard.php";
require_once __DIR__ . "/../../../includes/MysqlConnect.php";

session_start();

$IdRace = 0;
$NOM_COURSE = '';
$ANNEE_COURSE = 0;

// Récupération de la course
if (isset($_GET['IdRace']) || isset($_SESSION["IdRace"])) {

    if (isset($_GET['IdRace'])) {
        $IdRace = (int) $_GET['IdRace'];
        $_SESSION["IdRace"] = $IdRace;
    } else {
        $IdRace = (int) $_SESSION["IdRace"];
    }

    $stmt = $pdo->prepare(
        'SELECT * FROM Course WHERE ID = :idRace'
    );

    $stmt->execute([':idRace' => $IdRace]);

    $course = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$course) {
        exit("Course introuvable.");
    }

    $Date = date_parse($course['Date']);

    $ANNEE_COURSE = $Date['year'];
    $NOM_COURSE = $course["Nom_Course"];
}

// Vérification
if ($IdRace <= 0 || $NOM_COURSE === '' || $ANNEE_COURSE <= 0) {
    exit("Aucune course sélectionnée.");
}

// Nom du fichier
$filename = "Export" . $NOM_COURSE . $ANNEE_COURSE . ".csv";

// Requête SQL
$sql = '
    SELECT *
    FROM inscription
    WHERE course = :course
    ORDER BY nom ASC
';

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':course' => $NOM_COURSE . $ANNEE_COURSE
]);

// En-têtes HTTP
header('Content-Type: text/csv; charset=UTF-8');
header(
    'Content-Disposition: attachment; filename="' .
    preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) . '"'
);
header('Cache-Control: no-store, no-cache, must-revalidate');

// Sortie CSV
$output = fopen('php://output', 'w');

// BOM UTF-8 pour Excel
fwrite($output, "\xEF\xBB\xBF");

// Récupération des colonnes
$firstRow = $stmt->fetch(PDO::FETCH_ASSOC);

if ($firstRow) {

    // En-têtes
    fputcsv($output, array_keys($firstRow), ';', '"', '');

    // Première ligne
    fputcsv($output, array_values($firstRow), ';', '"', '');

    // Autres lignes
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    foreach ($row as $key => $value) {
        if ($value !== null && $value !== '') {
             $row[$key] = '="' . $value . '"';
        }
    }

    fputcsv($output, array_values($row), ';', '"', '');
}
}

fclose($output);
exit;

?>
