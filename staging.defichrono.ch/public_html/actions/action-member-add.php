<?php
/* Ajoute un athlète au compte connecté. Répond 1 si c'est enregistré, sinon un code d'erreur (voir athlete-fonctions.php). */
require_once __DIR__ . "/../includes/athlete-fonctions.php";
// La session d'abord : elle ne démarre plus si un fichier inclus a déjà affiché quelque chose
$login = loginPourAction();
require_once __DIR__ . "/../includes/MysqlConnect.php";
require_once __DIR__ . "/../includes/functions.php";

try {
    $athlete = lireAthlete($_POST, isset($_POST['nomAdd']) ? 'Add' : '');

    if ($login === null) {
        exit((string) ATHLETE_NON_CONNECTE);
    }
    if ($athlete === null) {
        exit((string) ATHLETE_INVALIDE);
    }

    // Toujours le compte connecté, jamais un compte envoyé par le formulaire
    $stmt = $pdo->prepare('INSERT INTO Membres
        (Nom, Prenom, mail, adresse, npa, localite, Pays, DateNaissance, club, Sexe, Valider, LoginCompte)
        VALUES
        (:nom, :prenom, :mail, :adresse, :npa, :localite, :pays, :dateNaissance, :club, :sexe, 1, :login)');
    $stmt->execute($athlete + ['login' => $login]);
    echo ATHLETE_OK;
} catch (Throwable $e) {
    error_log('Ajout athlète : ' . $e->getMessage());
    echo ATHLETE_ERREUR;
}
