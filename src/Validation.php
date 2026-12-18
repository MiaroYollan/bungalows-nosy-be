<?php
declare(strict_types=1);

namespace Bungalows;

/** Contrôles portant sur les personnes et la capacité d'un bungalow. */
final class Validation
{
    /** Contrôle le minimum d'adultes et la durée maximale du séjour (R4). */
    public static function erreursDureeEtAdultes(int $adultes, string $arrivee, string $depart): array
    {
        $erreurs = [];
        if ($adultes < 1) {
            $erreurs[] = 'La réservation doit comprendre au moins un adulte.';
        }

        // R1 signale déjà les dates invalides ou un départ antérieur/égal à l'arrivée.
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        if ($dateArrivee !== null && $dateDepart !== null) {
            $nuits = Dates::ecartJours($arrivee, $depart);
            if ($nuits > 30) {
                $erreurs[] = 'Le séjour ne peut pas dépasser 30 nuits.';
            }
        }

        return $erreurs;
    }

    /** Nombre de places requises : un adulte par place et une place pour deux enfants. */
    public static function placesNecessaires(int $adultes, int $enfants): int
    {
        return $adultes + intdiv($enfants + 1, 2);
    }

    /** Retourne un motif de refus si la capacité du bungalow est dépassée. */
    public static function erreursCapacite(int $adultes, int $enfants, int $capacite): array
    {
        $places = self::placesNecessaires($adultes, $enfants);
        if ($places > $capacite) {
            return ["La demande nécessite {$places} places, mais le bungalow a une capacité de {$capacite}."];
        }

        return [];
    }
}
