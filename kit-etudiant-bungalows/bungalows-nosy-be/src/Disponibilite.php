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
}
