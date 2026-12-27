
<?php
require_once __DIR__ . "/../includes/MysqlConnect.php";
require_once __DIR__ . "/../includes/functions.php";

try {

    $params = [
        ':nom'    => $_REQUEST['nom'] . '%',
        ':prenom' => $_REQUEST['prenom'] . '%'
    ];

    // Tables dans lesquelles effectuer la recherche
    $tables = ['inscription', 'Membres', 'ListePersonnes'];

    $array = [];
    $doublons = [];

    foreach ($tables as $table) {

        $sql = "SELECT * FROM `$table`
                WHERE Nom LIKE :nom
                AND Prenom LIKE :prenom
                ORDER BY id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($resultats as $personne) {

            $personne['DateNaissance'] = substr($personne['DateNaissance'], 0, 4);
   
            // Création d'une clé unique basée sur les 3 champs
            $cle = mb_strtolower(
                trim($personne['Nom']) . '|' .
                trim($personne['Prenom']) . '|' .
                trim($personne['DateNaissance'])
            );

            // Ajout uniquement si la personne n'existe pas déjà
            if (!isset($doublons[$cle])) {

                $doublons[$cle] = true;
                $array[] = $personne;

            }
        }
    }

    header('Content-Type: application/json; charset=utf-8');
    print(json_encode($array));

}
catch (Exception $e) {

    http_response_code(500);
    print(json_encode(['error' => $e->getMessage()]));

}
?>
