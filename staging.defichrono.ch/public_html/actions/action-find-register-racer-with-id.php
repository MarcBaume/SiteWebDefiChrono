<?php
   // On se connecte à MySQL
     require_once __DIR__ . "/../includes/functions.php";
    require_once __DIR__ . "/../includes/MysqlConnect.php";

try
{
    $idCoureur = isset($_REQUEST['IDCoureur'])
        ? filter_var($_REQUEST['IDCoureur'], FILTER_VALIDATE_INT)
        : false;

    if ($idCoureur === false || $idCoureur === null || $idCoureur < 1)
    {
        echo '-2';
        exit;
    }

    $sql = 'SELECT * FROM inscription WHERE ID = :id';

    $stmt = $pdo->prepare($sql);

    $stmt->execute(array(
        ':id' => $idCoureur
    ));

    // Récupération des données
    $array = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($array) > 0)
    {
        echo json_encode($array, JSON_UNESCAPED_UNICODE);
    }
    else
    {
        echo '-2';
    }
}
catch (Exception $e)
{
    echo '-1';
}


?>
