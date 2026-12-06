
<?php
header('Content-Type: application/json; charset=utf-8');
require_once('../includes/MysqlConnect.php');

// --------------------------------------------------
// 1. CONFIGURATION
// --------------------------------------------------

$secret ="992cf4210e463c334ba3d1a901d21db30296645dc9123ed303a62421d5567875";

if (empty($secret)) {
    http_response_code(500);
    exit(json_encode(['error' => 'Configuration webhook manquante']));
}

// --------------------------------------------------
// 2. LECTURE DU WEBHOOK
// --------------------------------------------------

$request = file_get_contents('php://input');

file_put_contents(
    __DIR__ . '/request.log',
    date('Y-m-d H:i:s') . ' ' . $request . PHP_EOL,
    FILE_APPEND | LOCK_EX
);

// --------------------------------------------------
// 3. VERIFICATION SIGNATURE PAYREXX
// --------------------------------------------------

$signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';

$expectedSignature = hash_hmac(
    'sha256',
    $request,
    $secret
);

if (
    empty($signature) ||
    !hash_equals($expectedSignature, $signature)
) {
    http_response_code(401);
    exit(json_encode(['error' => 'Signature invalide']));
}

// --------------------------------------------------
// 4. DECODAGE JSON
// --------------------------------------------------

$data = json_decode($request, true);

if (
    json_last_error() !== JSON_ERROR_NONE ||
    !isset($data['transaction'])
) {
    http_response_code(400);
    exit(json_encode(['error' => 'JSON invalide']));
}

$transaction = $data['transaction'];

$referenceId = $transaction['invoice']['number'] ?? '';
$status      = $transaction['status'] ?? '';
$email       = $transaction['contact']['email'] ?? '';
$uuid        = $transaction['uuid'] ?? null;

if (empty($referenceId)) {
    http_response_code(400);
    exit(json_encode(['error' => 'Référence manquante']));
}

// On ne traite que les paiements confirmés
if ($status !== 'confirmed') {
    http_response_code(200);
    exit(json_encode([
        'success' => true,
        'message' => 'Statut ignoré : ' . $status
    ]));
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    exit(json_encode(['error' => 'Email invalide']));
}

// --------------------------------------------------
// 5. CONNEXION PDO
// --------------------------------------------------


try {

    $pdo->beginTransaction();

    // Recherche et verrouillage des inscriptions
    $sql = "SELECT *
            FROM inscription
            WHERE OrderPayement = :reference
            FOR UPDATE";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':reference' => $referenceId
    ]);

    $inscriptions = $stmt->fetchAll();

    if (empty($inscriptions)) {
        $pdo->rollBack();

        http_response_code(404);

        exit(json_encode([
            'error' => 'Aucune inscription trouvée'
        ]));
    }

    // --------------------------------------------------
    // 6. MISE A JOUR DES INSCRIPTIONS
    // --------------------------------------------------

    $sql = "UPDATE inscription
            SET Payer = 'Payé'
            WHERE OrderPayement = :reference";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':reference' => $referenceId
    ]);

    // --------------------------------------------------
    // 7. PREPARATION DU MAIL
    // --------------------------------------------------

    $message = '
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Confirmation inscription(s)</title>
        <style>
            table, td, th {
                border: 1px solid;
                padding: 5px;
            }
            table {
                border-collapse: collapse;
            }
        </style>
    </head>
    <body>

    <h2 style="background-color:#3D6CA4;padding:10px;color:#fff">
        Confirmation inscription(s)
    </h2>

    <table>
        <tr>
            <th>Course</th>
            <th>Nom</th>
            <th>Prénom</th>
            <th>Parcours</th>
            <th>Catégorie</th>
            <th>Type</th>
            <th>Prix</th>
        </tr>';

    foreach ($inscriptions as $row) {

        $message .= '<tr>';

        $message .= '<td>' .
            htmlspecialchars($row['course'] ?? '', ENT_QUOTES, 'UTF-8') .
            '</td>';

        $message .= '<td>' .
            htmlspecialchars($row['Nom'] ?? '', ENT_QUOTES, 'UTF-8') .
            '</td>';

        $message .= '<td>' .
            htmlspecialchars($row['Prenom'] ?? '', ENT_QUOTES, 'UTF-8') .
            '</td>';

        $message .= '<td>' .
            htmlspecialchars($row['parcours'] ?? '', ENT_QUOTES, 'UTF-8') .
            '</td>';

        $message .= '<td>' .
            htmlspecialchars($row['NomCategorie'] ?? '', ENT_QUOTES, 'UTF-8') .
            '</td>';

        $message .= '<td>' .
            htmlspecialchars($row['NbrEtape'] ?? '', ENT_QUOTES, 'UTF-8') .
            '</td>';

        $message .= '<td>' .
            htmlspecialchars($row['Prix'] ?? '', ENT_QUOTES, 'UTF-8') .
            '</td>';

        $message .= '</tr>';
    }

    $message .= '
    </table>

    <p>Défi Chrono vous souhaite une bonne course.</p>

    <p>
        <img style="width:200px"
        src="https://defichrono.ch/images/LogoDefiChrono2023.png">
    </p>

    <i>
    * Le paiement sera remboursé seulement sur présentation
    d\'un certificat médical à transmettre par e-mail
    à info@juradefichrono.ch
    </i>

    </body>
    </html>';

    $sujet = 'Confirmation inscription(s) Défi chrono';

    // --------------------------------------------------
    // 8. ENREGISTREMENT UNIQUE DE LA NOTIFICATION
    // --------------------------------------------------

    $sql = "INSERT IGNORE INTO paiement_notifications
            (reference_id, email, sujet, message, statut)
            VALUES (:reference, :email, :sujet, :message, 'pending')";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':reference' => $referenceId,
        ':email' => $email,
        ':sujet' => $sujet,
        ':message' => $message
    ]);

    // Validation de la transaction SQL
    $pdo->commit();

    // --------------------------------------------------
    // 9. RESERVATION DE L'ENVOI DU MAIL
    // --------------------------------------------------

    // Un seul processus peut prendre en charge le mail.
    // Une tentative bloquée depuis plus de 10 minutes
    // peut être reprise après un incident serveur.

    $sql = "UPDATE paiement_notifications
            SET statut = 'sending',
                date_tentative = NOW()
            WHERE reference_id = :reference
            AND (
                statut IN ('pending', 'error')
                OR (
                    statut = 'sending'
                    AND date_tentative < NOW() - INTERVAL 10 MINUTE
                )
            )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':reference' => $referenceId
    ]);

    if ($stmt->rowCount() === 0) {

        echo json_encode([
            'success' => true,
            'message' => 'Paiement déjà traité ou email déjà envoyé'
        ]);

        exit;
    }

    // --------------------------------------------------
    // 10. RECUPERATION DU MAIL A ENVOYER
    // --------------------------------------------------

    $sql = "SELECT *
            FROM paiement_notifications
            WHERE reference_id = :reference";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':reference' => $referenceId
    ]);

    $notification = $stmt->fetch();

    // --------------------------------------------------
    // 11. ENVOI DU MAIL
    // --------------------------------------------------

    $headers = [
        'From' => 'Défi Chrono <webmaster@defichrono.ch>',
        'Reply-To' => 'Défi Chrono <webmaster@defichrono.ch>',
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/html; charset=UTF-8'
    ];

    $headersMail = '';

    foreach ($headers as $key => $value) {
        $headersMail .= $key . ': ' . $value . "\r\n";
    }

    require_once __DIR__ . '/../includes/Email.php';

    $envoi = envoyerEmail(
        $notification['email'],
        $notification['sujet'],
        $notification['message']
    );

    // --------------------------------------------------
    // 12. MISE A JOUR DU STATUT DE NOTIFICATION
    // --------------------------------------------------

    if ($envoi) {

        $sql = "UPDATE paiement_notifications
                SET statut = 'sent',
                    date_envoi = NOW()
                WHERE reference_id = :reference";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':reference' => $referenceId
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Paiement confirmé et email envoyé'
        ]);

    } else {

        $sql = "UPDATE paiement_notifications
                SET statut = 'error'
                WHERE reference_id = :reference";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':reference' => $referenceId
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Paiement confirmé, erreur envoi email'
        ]);
    }

}catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $erreur = [
        'date' => date('Y-m-d H:i:s'),
        'message' => $e->getMessage(),
        'fichier' => $e->getFile(),
        'ligne' => $e->getLine()
    ];

    file_put_contents(
        __DIR__ . '/webhook_errors.log',
        print_r($erreur, true) . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Erreur traitement webhook'
    ]);
}

?>
