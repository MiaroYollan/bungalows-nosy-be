<?php 
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public static function conflits(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorer = null
    ): int {
        $sql = "
            SELECT COUNT(*) FROM (
                SELECT 1
                   FROM reservation
                    WHERE id_bungalow = :b1
                        AND statut = 'CONFIRMEE'
                        AND arrivee < :d1
                        AND depart  > :a1
                        AND id <> :ignorer
                UNION ALL
                SELECT 1
                    FROM fermeture
                        WHERE id_bungalow = :b2
                            AND debut < :d2
                            AND fin   > :a2
            ) AS conflits
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            'b1' => $idBungalow,
            'd1' => $depart,
            'a1' => $arrivee,
            'ignorer' => $ignorer ?? 0,
            'b2' => $idBungalow,
            'd2' => $depart,
            'a2' => $arrivee,
        ]);

        return (int) $stmt->fetchColumn();
    }
}
