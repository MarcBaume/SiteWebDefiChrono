<?php
    require_once __DIR__ . "/../includes/functions.php";
    require_once __DIR__ . "/../includes/MysqlConnect.php";
try
{
       
  for ($i = 0; $i < $_REQUEST['NbrCode']; $i++)
  {
      $ValueCode = $_REQUEST['Code'];
      if ($_REQUEST['TypeCodeReduc'] == "ChoiceTypeRandom")
      {
      $caracteres = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
      $longueur = 4;
      $code = substr(str_shuffle($caracteres), 0, $longueur);
      $ValueCode = $_REQUEST['Code'].  $code;
      } 
        $sql = 'INSERT INTO CodeReduction
                (`Code`, `Course`, `ReductionCHF`, `DateLimit`, `Nom`, `Prenom`)
                VALUES
                (:code, :course, :reduction, :dateLimit, :nom, :prenom)';

        $stmt = $pdo->prepare($sql);

        $ResultAddInsc = $stmt->execute([
            ':code'       => $ValueCode,
            ':course'     => $_REQUEST['NomCourse'],
            ':reduction'  => $_REQUEST['ValueCode'],
            ':dateLimit'  => $_REQUEST['DateLimit'],
            ':nom'        => $_REQUEST['NomCode'],
            ':prenom'     => $_REQUEST['PrenomCode']
        ]);

          if (!$ResultAddInsc) {
        // Erreur lors de l'insertion

            print($i*-10);
          }
    }
    if ( $ResultAddInsc)
    {
      print(1);
    }

}
catch(Exception $e)
{
    print($e);
}    


?>
