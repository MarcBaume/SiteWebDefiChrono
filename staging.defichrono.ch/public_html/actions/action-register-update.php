<?php
// *************************************************************3
// mise à jour inscription 
// paramètre requis : NomCourse
// *************************************************************
require_once __DIR__ . "/../includes/MysqlConnect.php";	
require_once __DIR__ . "/../includes/functions.php";
try
{
    // Activation des exceptions PDO
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Récupération et validation de l'identifiant
    $idCoureur = isset($_REQUEST['IDCoureur'])
        ? filter_var($_REQUEST['IDCoureur'], FILTER_VALIDATE_INT)
        : false;

    if ($idCoureur === false || $idCoureur === null || $idCoureur < 1)
    {
        echo -2;
        exit;
    }


    $course = isset($_REQUEST['NomCourse'])
        ? $_REQUEST['NomCourse']
        : '';


    // Récupération du numéro de dossard
    $numDossard = isset($_REQUEST['num_dossard'])
        ? $_REQUEST['num_dossard']
        : '0';

    // Début de transaction
    $pdo->beginTransaction();

    // Vérification de l'existence du dossard
    if ($numDossard != "0" && $numDossard != "")
    {
        $sql = 'SELECT COUNT(*)
                FROM inscription
                WHERE course = :course
                AND NumDossard = :dossard
                AND ID != :id';

        $stmt = $pdo->prepare($sql);

        $stmt->execute(array(
            ':course'  => $course,
            ':dossard' => $numDossard,
            ':id'      => $idCoureur
        ));

        if ($stmt->fetchColumn() > 0)
        {
            $pdo->rollBack();
            echo -9999;
            exit;
        }
    }

    // Champs à modifier
    $champs = array(
        'NumDossard'  => 'num_dossard',
        'Nom'         => 'nom',
        'Prenom'      => 'prenom',
        'adresse'     => 'adresse',
        'npa'         => 'zip',
        'localite'    => 'ville',
        'DateNaissance' => 'date',
        'sexe'        => 'sexe',
        'NumCategorie' => 'NumCat',
        'parcours'    => 'NomParcours',
        'NomDepart'   => 'NomDepart',
        'NomCategorie' => 'NomCat',
        'club'        => 'club',
        'NomEquipe'   => 'NomEquipe',
        'TypeEquipe'  => 'TypeEquipe',
        'NbrEtape'    => 'NbrEtape',
        'Prix'        => 'Prix',
        'NomDisc1'    => 'NomDisc1',
        'PrenomDisc1' => 'PrenomDisc1',
        'NomDisc2'    => 'NomDisc2',
        'PrenomDisc2' => 'PrenomDisc2',
        'NomDisc3'    => 'NomDisc3',
        'PrenomDisc3' => 'PrenomDisc3',
        'NomDisc4'    => 'NomDisc4',
        'PrenomDisc4' => 'PrenomDisc4',
        'NomDisc5'    => 'NomDisc5',
        'PrenomDisc5' => 'PrenomDisc5',
        'NomDisc6'    => 'NomDisc6',
        'PrenomDisc6' => 'PrenomDisc6'
    );

    // Construction de la requête UPDATE
    $updates = array();
    $params = array();

    foreach ($champs as $colonne => $parametre)
    {
        $placeholder = ':v_' . $parametre;

        $updates[] = '`' . $colonne . '` = ' . $placeholder;

        $params[$placeholder] = isset($_REQUEST[$parametre])
            ? $_REQUEST[$parametre]
            : '';
    }

    // Mise à jour de la date
    $updates[] = '`DateUpdate` = CURRENT_TIMESTAMP';

    $params[':id'] = $idCoureur;

    $sql = 'UPDATE inscription
            SET ' . implode(', ', $updates) . '
            WHERE ID = :id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Validation de la transaction
    $pdo->commit();

    echo 1;
}
catch (Exception $e)
{
    if ($pdo->inTransaction())
    {
        $pdo->rollBack();
    }

    echo -2;
}

?>
