<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public function __construct(
        private PDO $db
    ) {
    }
    public function estDisponible(
        int $idBungalow,
        string $arrivee,
        string $depart
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM (
                SELECT id
                FROM reservation
                WHERE id_bungalow = :id_bungalow
                  AND statut = 'CONFIRMEE'
                  AND :arrivee < depart
                  AND :depart > arrivee

                UNION ALL

                SELECT id
                FROM fermeture
                WHERE id_bungalow = :id_bungalow
                  AND :arrivee < fin
                  AND :depart > debut
            ) AS blocages
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id_bungalow' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
        ]);

        return (int) $stmt->fetchColumn() === 0;
    }


    /**
     * Recherche la prochaine arrivée libre dans un horizon d'un an.
     *
     * Retourne la date trouvée ou null si aucune date n'est disponible.
     */
    public function prochaineArriveeLibre(
        int $idBungalow,
        int $nombreNuits,
        string $dateDebut
    ): ?string {
        if ($nombreNuits < 1 || Dates::lire($dateDebut) === null) {
            return null;
        }

        // Chercher de la date de début jusqu'à un an plus tard.
        $dateLimite = Dates::ajouter($dateDebut, 365);

        for (
            $arrivee = $dateDebut;
            $arrivee <= $dateLimite;
            $arrivee = Dates::ajouter($arrivee, 1)
        ) {
            $depart = Dates::ajouter($arrivee, $nombreNuits);

            if ($this->estDisponible($idBungalow, $arrivee, $depart)) {
                return $arrivee;
            }
        }

        return null;
    }

}
