
<?php
// On se connecte à MySQL
require_once __DIR__ . "/../includes/MysqlConnect.php";	
require_once __DIR__ . "/../includes/functions.php";
try
{
    $sql = "SELECT * FROM inscription
            WHERE Nom LIKE :nom
            AND Prenom LIKE :prenom";

    $stmt = $pdo->prepare($sql);

    $result = $stmt->execute([
        ':nom'    => $_REQUEST['nom'] . '%',
        ':prenom' => $_REQUEST['prenom'] . '%'
    ]);

    $array = array();

    if ($result) {
        $array = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($array) > 0)
        {
            print(json_encode($array));
            exit;
        }
    }

    $sql = "SELECT * FROM ListePersonnes
            WHERE Nom LIKE :nom
            AND Prenom LIKE :prenom";

    $stmt = $pdo->prepare($sql);

    $result = $stmt->execute([
        ':nom'    => $_REQUEST['nom'] . '%',
        ':prenom' => $_REQUEST['prenom'] . '%'
    ]);
  
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $array = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($array) > 0)
    {
        print(json_encode($array));
    }

      $sql = "SELECT * FROM Membres
            WHERE Nom LIKE :nom
            AND Prenom LIKE :prenom";

    $stmt = $pdo->prepare($sql);

    $result = $stmt->execute([
        ':nom'    => $_REQUEST['nom'] . '%',
        ':prenom' => $_REQUEST['prenom'] . '%'
    ]);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $array = $stmt->fetchAll(PDO::FETCH_ASSOC);
 
    print(json_encode($array));
    
}
catch (Exception $e)
{
    print(-1);
}
?>
