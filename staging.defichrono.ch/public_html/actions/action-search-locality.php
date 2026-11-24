<?php
	require_once __DIR__ . "/../includes/MysqlConnect.php";	
     require_once __DIR__ . "/../includes/functions.php";
try
{

     $sql = "SELECT * FROM Localite
          WHERE NPA = :zip
          ORDER BY Localite ASC";

     $stmt = $pdo->prepare($sql);
     $result = $stmt->execute([
     ':zip' => $_REQUEST['zip']
     ]);

     $array = array();
     if ($result) 
     {
    // Mise de chaque donnée dans le tableau
          while ($donnees = $stmt->fetch(PDO::FETCH_ASSOC)) 
          {
               $array[] = $donnees;
             
          }
          echo json_encode($array); 
     }
}
catch(Exception $e)
{
     print(-1);
}    


?>
