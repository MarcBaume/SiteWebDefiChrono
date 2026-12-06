 <?php 
    require_once __DIR__ . "/../../../includes/member-guard.php";	
    require_once __DIR__ . "/../../../includes/MysqlConnect.php";	
	session_start();
 $IdRace  = 0;
    // Si une course est choisie
    if (isset($_GET['IdRace']) || isset($_SESSION["IdRace"]))
    {
        if (isset($_GET['IdRace']))
        {
            $IdRace  = (int) $_GET['IdRace'];
            $_SESSION["IdRace"] = $IdRace;
        }
        else
        {
           $IdRace  =  (int) $_SESSION["IdRace"];
        }
            // 1. Préparation de la requête avec un marqueur nommé
        $stmt = $pdo->prepare('SELECT * FROM Course WHERE ID = :idRace');

        // 2. Exécution en passant la variable sécurisée
        $stmt->execute([':idRace' =>  $IdRace ]);

        // 3. Récupération des résultats
        $allCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Si le tableau n'est pas vide
        if (count($allCourses)> 0) 
        {
            foreach ($allCourses as $course) 
            {
                $DateCourse =  $course['Date'];
                $Date =  date_parse($course['Date']);
                $ANNEE_COURSE = $Date['year']; 
                $Month = $Date['month']; 
                $Day = $Date['day']; 
                $NOM_COURSE = $course["Nom_Course"];
                $Nbr_etape =  $course["nbr_etape"] ;
                $Site = $course['Site'];
                break;
            }
        }
    // Suive de l'événemnt
    }

// Nom du fichier
$filename = "Export" . $NOM_COURSE . $ANNEE_COURSE . ".csv";

// Requête SQL avec filtre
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
header('Content-Type: text/csv; charset=windows-1252');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Ouverture de la sortie navigateur
$output = fopen('php://output', 'w');
// Récupération des colonnes
$firstRow = $stmt->fetch(PDO::FETCH_ASSOC);

if ($firstRow) {

    // En-têtes CSV
    fputcsv($output, array_keys($firstRow), ';', '"', '');

    // Première ligne
    fputcsv($output, array_values($firstRow), ';', '"', '');

    // Autres lignes
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, array_values($row), ';', '"', '');
    }
}

fclose($output);
exit;

?>
	 