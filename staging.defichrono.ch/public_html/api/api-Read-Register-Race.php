<?php
require_once __DIR__ . '/../includes/MysqlConnect.php';
require_once __DIR__ .  '/check_api_token.php';
require_once __DIR__ . '/response.php';
// -------------------------------------------------------------------------
// 1. CONFIGURATION DES EN-TÊTES (CORS & JSON)
// -------------------------------------------------------------------------
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Gestion de la requête de pré-vérification (Preflight) des navigateurs/clients
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// -------------------------------------------------------------------------
// 2. DONNÉES DE SIMULATION (Base de données temporaire)
// -------------------------------------------------------------------------
$register = [];

// Récupération de la méthode HTTP
$method = $_SERVER['REQUEST_METHOD'];

// -------------------------------------------------------------------------
// 3. ROUTAGE ET TRAITEMENT DE LA REQUÊTE
// -------------------------------------------------------------------------
switch ($method) {

    // Récupérer les produits
    case 'GET':
           // Lecture du flux JSON envoyé par l'application C#
        $json_recu = file_get_contents("php://input");
        $donnees = json_decode($json_recu, true);

        // Validation stricte des données reçues
        $nomCourse = isset($_GET['course']) ? $_GET['course'] : "";
        //echo "course: ".$nomCourse;
        // Configuration du DSN (Data Source Name)
        $dsn = "mysql:host=$host;dbname=$db;charset=$charset";

        // Options de configuration PDO pour la sécurité et la gestion des erreurs
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Active les exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Tableaux associatifs par défaut
            PDO::ATTR_EMULATE_PREPARES   => false,                  // Utilise les vraies requêtes préparées
        ];
        $sql = 'SELECT * FROM inscription
                WHERE course = :course
                ORDER BY Date DESC';

  $params = array(
            ':course'  => $nomCourse
        );
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $array = $stmt->fetchAll(PDO::FETCH_ASSOC);

        try {
        http_response_code(200);
        echo json_encode($array);
        break;

        }
        catch (PDOException $e) {
            // Gestion des erreurs de connexion ou de requête
            echo "Erreur d'insertion : " . $e->getMessage();
        }

}

?>