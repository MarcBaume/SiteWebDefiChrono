
<?php

require_once __DIR__ . '/../includes/Email.php';

$destinataire = 'marcbaume12@gmail.com';

$message = '
<html>
<body>
    <h2>Test Défi Chrono</h2>
    <p>Le système SMTP fonctionne correctement !</p>
</body>
</html>';

if (envoyerEmail(
    $destinataire,
    'Test SMTP Défi Chrono',
    $message
)) {
    echo 'Email envoyé avec succès';
} else {
    echo 'Erreur lors de l\'envoi';
}

?>
