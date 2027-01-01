<?php
/**
 * Résultats en direct : même page que resultats.php, mais les données viennent de
 * api/api-resultats-live.php et se mettent à jour toutes seules (js/resultats-live.js).
 */
$modeLive = true;
require __DIR__ . '/resultats.php';
