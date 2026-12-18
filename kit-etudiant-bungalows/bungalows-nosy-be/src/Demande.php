<?php
declare(strict_types=1);

namespace Bungalows;

final class Demande
{
    /**
     * R1 
     * @return list<string>
     */
    public static function validerDates(string $arrivee, string $depart, string $dateDuJour): array
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return ['Date invalide : utilisez le format AAAA-MM-JJ (ex. 2027-02-10).'];
        }
        if ($arrivee < $dateDuJour) {
            return ["L'arrivée ne peut pas être dans le passé."];
        }
        if ($depart <= $arrivee) {
            return ['Le départ doit être strictement après l’arrivée.'];
        }
        return [];
    }

}