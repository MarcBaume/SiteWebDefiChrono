<?php
/* Modifie un athlète du compte connecté. Répond 1 si c'est enregistré, sinon un code d'erreur (voir athlete-fonctions.php). */
require_once __DIR__ . "/../includes/athlete-fonctions.php";
// La session d'abord : elle ne démarre plus si un fichier inclus a déjà affiché quelque chose
$login = loginPourAction();
require_once __DIR__ . "/../includes/MysqlConnect.php";
require_once __DIR__ . "/../includes/functions.php";

try {
    $id      = (int) ($_POST['ID'] ?? 0);
    $athlete = lireAthlete($_POST);

    if ($login === null) {
        exit((string) ATHLETE_NON_CONNECTE);
    }
    if (!athleteDuCompte($pdo, $id, $login)) {
        exit((string) ATHLETE_INTROUVABLE);
    }
    if ($athlete === null) {
        exit((string) ATHLETE_INVALIDE);
    }

    $stmt = $pdo->prepare('UPDATE Membres SET
        Nom = :nom, Prenom = :prenom, mail = :mail, adresse = :adresse, npa = :npa, localite = :localite,
        Pays = :pays, DateNaissance = :dateNaissance, club = :club, Sexe = :sexe, Valider = 1
        WHERE ID = :id AND LoginCompte = :login');
    $stmt->execute($athlete + ['id' => $id, 'login' => $login]);
    echo ATHLETE_OK;
} catch (Throwable $e) {
    error_log('Modification athlète : ' . $e->getMessage());
    echo ATHLETE_ERREUR;
}
