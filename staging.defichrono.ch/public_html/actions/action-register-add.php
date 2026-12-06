<?php
require_once __DIR__ . "/../includes/MysqlConnect.php";	
 require_once __DIR__ . "/../includes/functions.php";
$Status = "sur place";
$sql = "INSERT INTO inscription (
    `Nom`, `Prenom`, `adresse`, `npa`, `localite`,
    `DateNaissance`, `sexe`, `club`, `NumCategorie`, `mail`,
    `parcours`, `course`, `NomDepart`, `NomCategorie`, `NomEquipe`,
    `NomDisc2`, `PrenomDisc2`, `NomDisc3`, `PrenomDisc3`,
    `NomDisc4`, `PrenomDisc4`, `NomDisc5`, `PrenomDisc5`,
    `NomDisc6`, `PrenomDisc6`,  `NomDisc1`,
    `PrenomDisc1`, `Payer`, `PayementOnLine`,
     `TypeEquipe`,  `NbrEtape`,
    `Remarques`
)
VALUES ( :nom, :prenom, :adresse, :npa, :localite,
    :date_naissance, :sexe, :club, :num_categorie, :mail,
    :parcours, :course, :nom_depart, :nom_categorie, :nom_equipe,
    :nom_disc2, :prenom_disc2, :nom_disc3, :prenom_disc3,
    :nom_disc4, :prenom_disc4, :nom_disc5, :prenom_disc5,
    :nom_disc6, :prenom_disc6,   :nom_disc1,
    :prenom_disc1, :payer, :payement_online,
    :type_equipe, :nbr_etape,
    :remarques
)";

$stmt = $pdo->prepare($sql);

$ResultAddInsc = $stmt->execute([
    ':nom'            => majuscules($_POST["nom"]),
    ':prenom'         => majuscules($_POST["prenom"]),
    ':adresse'        => $_POST['adresse'],
    ':npa'            => $_POST['zip'],
    ':localite'       => majuscules($_POST['ville']),
    ':date_naissance' => $_POST['date'],
    ':sexe'           => $_POST['sexe'],
    ':club'           => $_POST['club'],
    ':num_categorie'  => $_POST['NumCat'],
    ':mail'           => $_POST["email"],
    ':parcours'       => $_POST["NomParcours"],
    ':course'         => $_POST["NomCourse"],
    ':nom_depart'     => $_POST["NomDepart"],
    ':nom_categorie'  => $_POST["NomCat"],
    ':nom_equipe'     => $_POST["NomEquipe"],
    ':nom_disc2'      => $_POST['NomDisc2'],
    ':prenom_disc2'   => $_POST['PrenomDisc2'],
    ':nom_disc3'      => $_POST['NomDisc3'],
    ':prenom_disc3'   => $_POST['PrenomDisc3'],
    ':nom_disc4'      => $_POST['NomDisc4'],
    ':prenom_disc4'   => $_POST['PrenomDisc4'],
    ':nom_disc5'      => $_POST['NomDisc5'],
    ':prenom_disc5'   => $_POST['PrenomDisc5'],
    ':nom_disc6'      => $_POST['NomDisc6'],
    ':prenom_disc6'   => $_POST['PrenomDisc6'],
    ':nom_disc1'      => $_POST['NomDisc1'],
    ':prenom_disc1'   => $_POST['PrenomDisc1'],
    ':payer'          => $Status,
    ':payement_online'=> $_POST['OnLine'],
    ':type_equipe'    => $_POST['Equipe'],
    ':nbr_etape'      => $_POST['NbrEtape'],
    ':remarques'      => $_POST['Remarques']
]);

if ($ResultAddInsc) {
    // Récupération de l'identifiant de la dernière inscription
    $last_id = $pdo->lastInsertId();
    header('Location: ../pages/admin/inscriptions/endInscriptionSurPlace.php?IdRace=' . $_POST['IdRaceSelected'] .
        '&LastAdresseID=' . $last_id);

    exit;
}
?>
