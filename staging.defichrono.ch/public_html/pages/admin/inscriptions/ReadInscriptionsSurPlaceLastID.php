

<?php

$DateCourse =  $_REQUEST['DateCourse'];
$Date =  date_parse($_REQUEST['DateCourse']);
$ANNEE_COURSE = $Date['year']; 
$Month = $Date['month']; 
$Day = $Date['day']; 

  // On se connecte à MySQL
include("../../MysqlConnect.php");
<?php
try {
    $sql = 'SELECT * FROM inscription WHERE ID LIKE :id';

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':id' => ($_REQUEST['LastAdresseID'] ?? '') . '%'
    ]);

    $array = [];

    while ($donnees = $stmt->fetch(PDO::FETCH_ASSOC)) {

               array_push($array, $donnees );
          }

          print( json_encode($array)); 
}
     else
     { 
          print(-2);
     }
}
catch(Exception $e)
{
     print(-1);
}    


?>
