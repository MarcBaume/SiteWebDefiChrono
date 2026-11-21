<?php
	
  // On se connecte à MySQL
    require_once __DIR__ . "/../../../includes/MysqlConnect.php";	
$i = 0;
try
{

    $sql = 'SELECT * FROM inscription ORDER BY Date DESC  ';

    $stmt = $pdo->prepare($sql);

    $stmt->execute();

    $array = [];

    while ($donnees = $stmt->fetch(PDO::FETCH_ASSOC)) {

    
               $i  = $i  + 1 ;
               if ($i > 50)
               {
                    break;
               }
               array_push($array, $donnees );
          }

          print( json_encode($array)); 
}
catch(Exception $e)
{
     print(-1);
}    


?>
