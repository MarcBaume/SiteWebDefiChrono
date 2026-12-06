<?php

require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

// Vérification Keycloak
$utilisateur = verifierToken();

// Connexion base de données
require_once __DIR__ . "/../includes/MysqlConnect.php";	
require_once __DIR__ . "/../includes/functions.php";

// Exemple de lecture
   $sql = 'SELECT * FROM inscription
                WHERE course = :course';

        $params = array(
            ':course'  => $nomCourse
        );

$stmt = $pdo->query("SELECT * FROM inscription");


echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));