


<?php
  // On se connecte à MySQL
require_once __DIR__ . "/../includes/MysqlConnect.php";	
require_once __DIR__ . "/../includes/functions.php";
try
{
    if (isset($_REQUEST['IDCoureur']) && strlen($_REQUEST['IDCoureur']) > 0)
    {
        $idCoureur = filter_var($_REQUEST['IDCoureur'], FILTER_VALIDATE_INT);

        if ($idCoureur === false || $idCoureur <= 0)
        {
            print(-20);
        }
        else
        {
            $sql = "DELETE FROM inscription WHERE ID = :id";

            $stmt = $pdo->prepare($sql);

            if ($stmt->execute(array(':id' => $idCoureur)))
            {
                print(1);
            }
            else
            {
                print(-2);
            }
        }
    }
    else
    {
        print(-20);
    }
}
catch (Exception $e)
{
    print(-1);
} 


?>
