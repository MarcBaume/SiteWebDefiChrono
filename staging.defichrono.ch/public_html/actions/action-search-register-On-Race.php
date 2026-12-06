
<?php
	
  // On se connecte à MySQL
  require_once __DIR__ . "/../includes/MysqlConnect.php";	
require_once __DIR__ . "/../includes/functions.php";
try
{
    $find = isset($_REQUEST["FindRacer"]) ? trim($_REQUEST["FindRacer"]) : '';
    $nomCourse = isset($_REQUEST["NomCourse"]) ? trim($_REQUEST["NomCourse"]) : '';
    $tableau = preg_split('/\s+/', $find);

    if (count($tableau) >= 2)
    {
        $sql = 'SELECT * FROM inscription
                WHERE course = :course
                AND (
                    (Nom LIKE :nom1 AND Prenom LIKE :prenom1)
                    OR
                    (Nom LIKE :nom2 AND Prenom LIKE :prenom2)
                )
                ORDER BY Date DESC';

        $params = array(
            ':course'  => $nomCourse,
            ':nom1'    => $tableau[0] . '%',
            ':prenom1' => $tableau[1] . '%',
            ':nom2'    => $tableau[1] . '%',
            ':prenom2' => $tableau[0] . '%'
        );
    }
    else
    {
        $sql = 'SELECT * FROM inscription
                WHERE course = :course
                AND (
                    Nom LIKE :nom
                    OR NumDossard LIKE :dossard
                    OR NomEquipe LIKE :equipe
                    OR Prenom LIKE :prenom
                )
                ORDER BY Date DESC';

        $recherche = $find . '%';

        $params = array(
            ':course'  => $nomCourse,
            ':nom'     => $recherche,
            ':dossard' => $recherche,
            ':equipe'  => $recherche,
            ':prenom'  => $recherche
        );
    }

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
