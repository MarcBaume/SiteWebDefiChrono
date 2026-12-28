<?php
/* Supprime un athlète du compte connecté, puis revient au profil. */
ob_start(); // la redirection doit rester possible après les fichiers inclus
require_once __DIR__ . "/../includes/athlete-fonctions.php";
// La session d'abord : elle ne démarre plus si un fichier inclus a déjà affiché quelque chose
$login = loginPourAction();
require_once __DIR__ . "/../includes/MysqlConnect.php";

if ($login === null) {
    header('Location: /');
    exit;
}

$message = 'erreur';
try {
    $stmt = $pdo->prepare('DELETE FROM Membres WHERE ID = :id AND LoginCompte = :login');
    $stmt->execute(['id' => (int) ($_POST['ID'] ?? 0), 'login' => $login]);
    if ($stmt->rowCount() > 0) {
        $message = 'supprime';
    }
} catch (Throwable $e) {
    error_log('Suppression athlète : ' . $e->getMessage());
}
header('Location: /pages/member/index.php?message=' . $message);
