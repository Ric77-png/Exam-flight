<?php
declare(strict_types=1);

namespace Bungalows;

final class Remises
{
    /**
     *  pourcentage de remise de longue durée selon le nombre de nuits.
     */
    public static function longueDuree(int $nuits): int
    {
        if ($nuits >= 14) {
            return 15;
        }
        if ($nuits >= 7) {
            return 10;
        }
        return 0;
    }

    /**
     *  montant de la remise en ariary, arrondi 0,5 vers le haut.
     */
    public static function montant(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}