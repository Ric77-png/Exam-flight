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

        /**
     * R9 : pourcentage de remise de fidélité.
     * Ne s'applique pas si le séjour contient une nuit de haute saison.
     */
    public static function fidelite(int $sejoursTermines, bool $contientHauteSaison): int
    {
        if ($contientHauteSaison) {
            return 0;
        }
        if ($sejoursTermines >= 5) {
            return 8;
        }
        if ($sejoursTermines >= 2) {
            return 5;
        }
        return 0;
    }

    /**
     * R9 : nombre de séjours terminés pour un client (email insensible à la casse).
     */
    public static function sejoursTermines(\PDO $db, string $email, string $dateDuJour): int
    {
        $stmt = $db->prepare(
            "SELECT COUNT(*)
             FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND lower(trim(email)) = lower(trim(?))
               AND depart <= ?"
        );
        $stmt->execute([$email, $dateDuJour]);
        return (int) $stmt->fetchColumn();
    }

        /**
     * R10 : choisit la remise à appliquer (la plus forte ; longue durée si égalité).
     *
     * @return array{pourcentage:int, type:string, montant:int}
     */
    public static function choisir(int $sousTotal, int $pctLongueDuree, int $pctFidelite): array
    {
        if ($pctLongueDuree >= $pctFidelite) {
            $pct = $pctLongueDuree;
            $type = 'longue durée';
        } else {
            $pct = $pctFidelite;
            $type = 'fidélité';
        }

        return [
            'pourcentage' => $pct,
            'type' => $type,
            'montant' => self::montant($sousTotal, $pct),
        ];
    }
}