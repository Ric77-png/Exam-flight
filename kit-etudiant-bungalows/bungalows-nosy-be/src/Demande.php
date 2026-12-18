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

    $erreurs = [];
    if ($arrivee < $dateDuJour) {
        $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
    }
    if ($depart <= $arrivee) {
        $erreurs[] = 'Le départ doit être strictement après l’arrivée.';
    }
    return $erreurs;
}

  /**
     * R3 
     * @return list<string>
     */
    public static function validerCapacite(int $adultes, int $enfants, int $capacite): array
    {
        $places = $adultes + (int) ceil($enfants / 2);
        if ($places > $capacite) {
            return ["Capacité dépassée : {$places} place(s) demandée(s) pour {$capacite}."];
        }
        return [];
    }

    /**
     * R4 
     * @return list<string>
     */
    public static function validerDureeEtAdultes(string $arrivee, string $depart, int $adultes): array
    {
        $erreurs = [];
        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if (Dates::ecartJours($arrivee, $depart) > 30) {
            $erreurs[] = 'Un séjour dure 30 nuits au plus.';
        }
        return $erreurs;
    }
}