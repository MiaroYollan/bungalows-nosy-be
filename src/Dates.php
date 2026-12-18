<?php
declare(strict_types=1);

namespace Bungalows;

use DateTimeImmutable;

/**
 * Outils de dates fournis aux étudiants. Toutes les dates sont des chaînes « AAAA-MM-JJ ».
 */
final class Dates
{
    /** Retourne la date, ou null si le texte n'est pas une vraie date (ex. 2027-02-30). */
    public static function lire(string $texte): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $texte)) {
            return null;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);
        if ($d === false || $d->format('Y-m-d') !== $texte) {
            return null;
        }
        return $d;
    }

    /** Contrôle les dates d'un séjour selon R1. Retourne les motifs de refus. */
    public static function erreursSejour(string $arrivee, string $depart, string $jour): array
    {
        $erreurs = [];
        $dateArrivee = self::lire($arrivee);
        $dateDepart = self::lire($depart);
        $dateJour = self::lire($jour);

        if ($dateArrivee === null) {
            $erreurs[] = "La date d'arrivée doit être une vraie date au format AAAA-MM-JJ.";
        }
        if ($dateDepart === null) {
            $erreurs[] = "La date de départ doit être une vraie date au format AAAA-MM-JJ.";
        }
        if ($dateJour === null) {
            $erreurs[] = 'La date du jour doit être une vraie date au format AAAA-MM-JJ.';
        }

        if ($dateArrivee !== null && $dateJour !== null && $dateArrivee < $dateJour) {
            $erreurs[] = "La date d'arrivée ne peut pas être dans le passé.";
        }
        if ($dateArrivee !== null && $dateDepart !== null && $dateDepart <= $dateArrivee) {
            $erreurs[] = 'La date de départ doit être strictement après la date d’arrivée.';
        }

        return $erreurs;
    }

    /** Nombre de jours de $de à $a (négatif si $a est avant $de). */
    public static function ecartJours(string $de, string $a): int
    {
        return (int) self::lire($de)->diff(self::lire($a))->format('%r%a');
    }

    /** Ajoute (ou retire) des jours à une date. */
    public static function ajouter(string $date, int $jours): string
    {
        return self::lire($date)->modify(($jours >= 0 ? '+' : '') . $jours . ' day')->format('Y-m-d');
    }

    /**
     * Liste des nuits d'un séjour : de l'arrivée (incluse) au départ (exclu).
     * nuits('2027-01-10', '2027-01-12') donne ['2027-01-10', '2027-01-11'].
     */
    public static function nuits(string $arrivee, string $depart): array
    {
        $liste = [];
        for ($n = $arrivee; $n < $depart; $n = self::ajouter($n, 1)) {
            $liste[] = $n;
        }
        return $liste;
    }
}
