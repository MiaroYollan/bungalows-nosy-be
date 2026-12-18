<?php 
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    /**
     * Première date d'arrivée, à partir de $debutRecherche, pour laquelle
     * $nuits consécutives sont libres sur un horizon d'un an.
     * Retourne null si aucune date ne convient.
     */
    public static function prochaineArriveeLibre(
        PDO $db,
        int $idBungalow,
        int $nuits,
        string $debutRecherche
    ): ?string {
        if ($nuits < 1 || Dates::lire($debutRecherche) === null) {
            return null;
        }

        $existe = $db->prepare('SELECT 1 FROM bungalow WHERE id = :id');
        $existe->execute(['id' => $idBungalow]);
        $bungalowExiste = $existe->fetchColumn();
        $existe->closeCursor();
        if (!$bungalowExiste) {
            return null;
        }

        for ($i = 0; $i <= 365; $i++) {
            $arrivee = Dates::ajouter($debutRecherche, $i);
            $depart = Dates::ajouter($arrivee, $nuits);
            if (self::conflits($db, $idBungalow, $arrivee, $depart) === 0) {
                return $arrivee;
            }
        }

        return null;
    }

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
