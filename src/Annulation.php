<?php
declare(strict_types=1);

namespace Bungalows;

/** Calcul de la pénalité, du remboursement et du reste dû (R13). */
final class Annulation
{
    /**
     * Calcule les montants selon les paliers hors haute saison.
     * Le doublement des seuils en haute saison relève de R14.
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
        $pourcentage = self::pourcentagePenalite($joursAvant);
        $penalite = intdiv($net * $pourcentage + 50, 100); // arrondi à l'ariary le plus proche

        return [
            'jours_avant' => $joursAvant,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }

    /** Paliers hors haute saison : 14+, 7–13, 2–6, puis 0–1 jour ou arrivée dépassée. */
    private static function pourcentagePenalite(int $joursAvant): int
    {
        if ($joursAvant >= 14) {
            return 0;
        }
        if ($joursAvant >= 7) {
            return 30;
        }
        if ($joursAvant >= 2) {
            return 70;
        }
        return 100;
    }
}
