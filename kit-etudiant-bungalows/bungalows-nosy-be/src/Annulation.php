<?php
declare(strict_types=1);

namespace Bungalows;

final class Annulation
{
    /**
     * R13/R14 : pourcentage de pénalité selon les jours avant l'arrivée.
     */
    public static function pourcentage(int $joursAvant, bool $arriveeHauteSaison): int
    {
        //R14 : Seuils doublés si haute saison
        if ($arriveeHauteSaison) {
            if ($joursAvant >= 28) return 0;
            if ($joursAvant >= 14) return 30;
            if ($joursAvant >= 4)  return 70;
            return 100;
        }
            
        if ($joursAvant >= 14) return 0;
        if ($joursAvant >= 7)  return 30;
        if ($joursAvant >= 2)  return 70;
        return 100;
    }

    /**
     * R13 : calcule pénalité, remboursement et reste dû.
     *
     * @return array{pourcentage:int, penalite:int, remboursement:int, reste_du:int}
     */
    public static function calcul(int $net, int $verse, int $joursAvant, bool $arriveeHauteSaison): array
    {
        $pct = self::pourcentage($joursAvant, $arriveeHauteSaison);
        $penalite = intdiv($net * $pct + 50, 100);
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        return [
            'pourcentage' => $pct,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }
}