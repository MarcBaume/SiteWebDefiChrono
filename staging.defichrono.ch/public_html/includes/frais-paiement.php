<?php
/* Frais d'un paiement en ligne : utilisés par le panier (montant demandé) et la facture (montant payé) */

const FRAIS_FIXES    = 1;
const FRAIS_POURCENT = 2;

/** Montants d'une liste d'inscriptions : ['inscriptions' => …, 'frais' => …, 'total' => …] */
function montantsPaiement(array $inscriptions): array
{
    $prix  = array_sum(array_map(static fn($inscription) => (float) $inscription['Prix'], $inscriptions));
    $frais = round($prix * FRAIS_POURCENT / 100 + FRAIS_FIXES, 2);
    return ['inscriptions' => round($prix, 2), 'frais' => $frais, 'total' => round($prix + $frais, 2)];
}

function prix(float $montant): string
{
    return number_format($montant, 2, '.', '') . ' CHF';
}
