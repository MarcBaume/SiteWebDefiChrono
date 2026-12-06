
<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../SMTPConfig.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function envoyerEmail($destinataire, $sujet, $message)
{
    $mail = new PHPMailer(true);

    try {

        // Configuration SMTP
        $mail->isSMTP();

        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;

        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;

        // Encodage
        $mail->CharSet = 'UTF-8';

        // Expéditeur
        $mail->setFrom(
            SMTP_FROM_EMAIL,
            SMTP_FROM_NAME
        );

        $mail->addReplyTo(
            SMTP_FROM_EMAIL,
            SMTP_FROM_NAME
        );

        // Destinataire
        $mail->addAddress($destinataire);

        // Contenu HTML
        $mail->isHTML(true);
        $mail->Subject = $sujet;
        $mail->Body    = $message;

        // Version texte
        $mail->AltBody = strip_tags($message);

        // Envoi
        $mail->send();

        return true;

    } catch (Exception $e) {

        echo(
            'Erreur PHPMailer : ' . $mail->ErrorInfo." psw: ".SMTP_PASSWORD."user: ".SMTP_USERNAME
        );

        return false;
    }
}

?>
