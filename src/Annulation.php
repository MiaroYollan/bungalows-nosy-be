<?php
declare(strict_types=1);

namespace Bungalows;

/** Calcul des pénalités d'annulation (R13 et R14). */
final class Annulation
{
    /**
     * Calcule la pénalité, le remboursement et le reste dû.
     * La saison de la nuit d'arrivée seule détermine les seuils (R14).
     */
    public static function calculer(
        string $arrivee,
        string $dateAnnulation,
        int $net,
        int $verse
    ): array {
        if (Dates::lire($arrivee) === null || Dates::lire($dateAnnulation) === null) {
            throw new \InvalidArgumentException('Les dates d’arrivée et d’annulation doivent être valides.');
        }
        if ($net < 0 || $verse < 0) {
            throw new \InvalidArgumentException('Le net et la somme versée ne peuvent pas être négatifs.');
        }

        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
        $hauteSaison = Tarification::saison($arrivee)['coefficient'] === 150;
        $pourcentage = self::pourcentagePenalite($joursAvant, $hauteSaison);
        $penalite = intdiv($net * $pourcentage + 50, 100); // arrondi à l'ariary le plus proche

        return [
            'jours_avant' => $joursAvant,
            'haute_saison' => $hauteSaison,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }

    /** Seuils doublés en haute saison selon la nuit d'arrivée uniquement. */
    private static function pourcentagePenalite(int $joursAvant, bool $hauteSaison): int
    {
        $seuilZero = $hauteSaison ? 28 : 14;
        $seuilTrente = $hauteSaison ? 14 : 7;
        $seuilSoixanteDix = $hauteSaison ? 4 : 2;

        if ($joursAvant >= $seuilZero) {
            return 0;
        }
        if ($joursAvant >= $seuilTrente) {
            return 30;
        }
        if ($joursAvant >= $seuilSoixanteDix) {
            return 70;
        }
        return 100;
    }
}
