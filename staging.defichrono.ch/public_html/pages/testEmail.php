
<?php
	require_once __DIR__ . "/../includes/Header.php";	
	require_once __DIR__ . "/../includes/dataRaceSelected.php";
    require_once __DIR__ . '/../includes/Email.php';

$course = 'Les Courses du Tabeillon2026';
$limit = 20;
$offset = isset($_GET['offset']) ? (int) $_GET['offset'] : 0;

// Récupérer les emails uniques
$sql = "SELECT MIN(mail) AS mail
        FROM inscription
        WHERE course = :course
        AND mail IS NOT NULL
        AND TRIM(mail) != ''
        GROUP BY LOWER(TRIM(mail))
        ORDER BY LOWER(TRIM(mail))
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

$stmt->bindValue(':course', $course);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

    $destinataire = trim($row['mail']);

    if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
        continue;
    }

    $message = "
    
<html>
<body>

    <p>Bonjour à toutes et à tous,</p>

<p><Le comité d'organisation tient à vous remercier chaleureusement pour votre participation aux Courses du Tabeillon cette année.</p>
</br>
<p>Votre présence et votre enthousiasme ont contribué au succès de notre manifestation.</p>
</br>
<p>Dans le but de nous améliorer et de faire évoluer les prochaines éditions, nous vous invitons à prendre quelques minutes pour répondre à notre questionnaire de satisfaction. </p>

<br>

<a href=' https://docs.google.com/forms/d/e/1FAIpQLScUpP5_gv3JnqFL9sENl1y5i-NkPci6mIjbcrACwZiUv1_snw/viewform?usp=publish-editor'> Lien du questionnaire </a>
<br>
<p>Vos remarques, suggestions et impressions nous sont précieuses et nous permettront de rendre les prochaines éditions encore plus réussies.</p>
<br>
<p>Nous vous remercions d'avance pour votre temps et votre précieux retour.</p>
<br>

<p>Au plaisir de vous retrouver nombreuses et nombreux lors de la prochaine édition des Courses du Tabeillon !</p>
<br>
<p>Avec nos salutations sportives</p>
<br>
Le comité d'organisation
</body>
</html>";
  echo "Envoyé : " . htmlspecialchars($destinataire) . "<br>";

        if (envoyerEmail(
            $destinataire,
            'Votre avis compte - Courses du Tabeillon 2026',
            $message
        )) {
            echo "Envoyé : " . htmlspecialchars($destinataire) . "<br>";
        } else {
            echo "Erreur : " . htmlspecialchars($destinataire) . "<br>";
        }
    
    // Petite pause entre les envois
    usleep(200000);
}

// Vérifier s'il reste des emails
if ($stmt->rowCount() > 0) {
    $nextOffset = $offset + $limit;

    echo '<br><a href="?offset=' . $nextOffset . '">Envoyer le lot suivant</a>';
}


?>
