<?php
declare(strict_types=1);

/**
 * Formate une date MySQL en français.
 *
 * Entrée : 2026-11-05 ou 2026-11-05 14:30:00
 * Sortie : 05 novembre 2026 ou 05 novembre 2026 à 14:30
 */
function formatMysqlDate(
    ?string $date,
    bool $withTime = false
): string {

    if (empty($date) || $date === '0000-00-00') {
        return '';
    }

    try {
        $dateObj = new DateTimeImmutable($date);

        $format = $withTime
            ? 'dd MMMM yyyy \'à\' HH:mm'
            : 'dd MMMM yyyy';

        $formatter = new IntlDateFormatter(
            'fr_CH',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            'Europe/Zurich',
            IntlDateFormatter::GREGORIAN,
            $format
        );

        return $formatter->format($dateObj) ?: '';

    } catch (Throwable $e) {
        return '';
    }
}

/** « LÉA » => « Léa », « jean-pierre » => « Jean-Pierre » */
function majuscules($inChaine)
{
    return mb_convert_case(trim((string) $inChaine), MB_CASE_TITLE, 'UTF-8');
}

function string2url($chaine) 
{ 
	$chaine = trim($chaine); 
	$chaine = strtr($chaine, 
   "ÀÁÂÃÄÅàáâãäåÒÓÔÕÖØòóôõöøÈÉÊËèéêëÇçÌÍÎÏìíîïÙÚÛÜùúûüÿÑñ", 
   "aaaaaaaaaaaaooooooooooooeeeeeeeecciiiiiiiiuuuuuuuuynn"); 
	$chaine = strtr($chaine,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"); 
	$chaine = preg_replace('#([^.a-z0-9]+)#i', '-', $chaine); 
		   $chaine = preg_replace('#-{2,}#','-',$chaine); 
		   $chaine = preg_replace('#-$#','',$chaine); 
		   $chaine = preg_replace('#^-#','',$chaine); 
	return $chaine; 
}

function generateRandomString($length = 4) 
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';

    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[random_int(0, $charactersLength - 1)];
    }

    return $randomString;
}
?>