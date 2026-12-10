<?php
    require_once __DIR__ . "/../includes/functions.php";
    require_once __DIR__ . "/../includes/MysqlConnect.php";
try
{

  function generateRandomString($length = 4) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';

    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[random_int(0, $charactersLength - 1)];
    }

    return $randomString;
}

     try
     {
       
        for ($i = 0; $i < $_REQUEST['NbrCode']; $i++)
        
          $ValueCode = $_REQUEST['Code'];
          if ($_REQUEST['TypeCodeReduc'] == "ChoiceTypeRandom")
           {
            $caracteres = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $longueur = 4;
            $code = substr(str_shuffle($caracteres), 0, $longueur);
            $ValueCode = $_REQUEST['Code'].  $code;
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

  if (!$ResultAddInsc) 
  {
    // Erreur lors de l'insertion
         
				print($i*-10);
			
  }
  if ( $ResultAddInsc == 1)
  {
    print(1);
  }

}
 catch(Exception $e)
{
	print(-2);
}    


catch(Exception $e)
{
    print($e);
}   
?>
