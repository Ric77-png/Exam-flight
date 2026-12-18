<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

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

}
