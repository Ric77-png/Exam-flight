<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Bungalows\Dates;

final class Tarification
{
    public function __construct(
        private PDO $db
    ) {
    }

    public static function pourcentageSaison(string $date): int
    {
        $moisJour = substr($date, 5, 5);

        // Haute saison :
        // Du 15 juillet au 15 septembre.
        // Du 15 décembre au 5 janvier.
        if (
            ($moisJour >= '07-15' && $moisJour <= '09-15')
            || $moisJour >= '12-15'
            || $moisJour <= '01-05'
        ) {
            return 150;
        }

        // Moyenne saison :
        // Du 1er mai au 14 juillet.
        // Du 16 septembre au 30 novembre.
        if (
            ($moisJour >= '05-01' && $moisJour <= '07-14')
            || ($moisJour >= '09-16' && $moisJour <= '11-30')
        ) {
            return 120;
        }

        // Toutes les autres dates : basse saison.
        return 100;
    }

    public static function pourcentageWeekEnd(string $date): int
    {
        $jour = (int) Dates::lire($date)->format('N');

        if ($jour === 5 || $jour === 6) {
            return 120;
        }

        return 100;
    }

    public static function prixNuit(int $prixBase, string $date): int
    {
        $saison = self::pourcentageSaison($date);
        $weekEnd = self::pourcentageWeekEnd($date);

        $numerateur = $prixBase * $saison * $weekEnd;

        return intdiv($numerateur + 5000, 10000);
    }

    public static function dureeMinimale(
        string $arrivee,
        string $depart
    ): int {
        $nuits = Dates::nuits($arrivee, $depart);

        $minimum = 1;

        foreach ($nuits as $nuit) {
            $moisJour = substr($nuit, 5, 5);

            // Règle prioritaire : Noël et Nouvel An.
            if (
                $moisJour >= '12-24'
                || $moisJour <= '01-01'
            ) {
                return 5;
            }

            // Haute saison : minimum de 3 nuits.
            if (self::pourcentageSaison($nuit) === 150) {
                $minimum = 3;
            }
        }

        return $minimum;
    }

}
