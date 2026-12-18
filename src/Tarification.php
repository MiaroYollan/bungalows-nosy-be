<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Règles de tarification par nuit. */
final class Tarification
{
    /** Retourne le nom et le coefficient de saison applicables à une nuit. */
    public static function saison(string $date): array
    {
        if (Dates::lire($date) === null) {
            throw new \InvalidArgumentException('La date de la nuit doit être au format AAAA-MM-JJ et exister.');
        }
        return self::saisonDepuisBase(Base::ouvrir(), $date);
    }

    /** Donne la saison de chacune des nuits, arrivée incluse et départ exclu. */
    public static function saisonsDuSejour(string $arrivee, string $depart): array
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null || $depart <= $arrivee) {
            throw new \InvalidArgumentException('Les dates du séjour doivent être valides et le départ après l’arrivée.');
        }

        $db = Base::ouvrir();
        $nuits = [];
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $nuits[] = ['date' => $nuit] + self::saisonDepuisBase($db, $nuit);
        }
        return $nuits;
    }

    /** Coefficient de 120 % le vendredi et le samedi, 100 % les autres jours. */
    public static function coefficientWeekend(string $date): int
    {
        $jour = Dates::lire($date);
        if ($jour === null) {
            throw new \InvalidArgumentException('La date de la nuit doit être au format AAAA-MM-JJ et exister.');
        }

        return in_array((int) $jour->format('N'), [5, 6], true) ? 120 : 100;
    }

    /** Prix d'une nuit, saison et week-end combinés, arrondi à l'ariary le plus proche. */
    public static function prixNuit(string $date, int $prixBase): int
    {
        if ($prixBase < 0) {
            throw new \InvalidArgumentException('Le prix de base ne peut pas être négatif.');
        }

        $saison = self::saison($date);
        $weekend = self::coefficientWeekend($date);
        $numerateur = $prixBase * $saison['coefficient'] * $weekend;
        return intdiv($numerateur + 5000, 10000);
    }

    /** Détail tarifaire de chaque nuit du séjour, départ exclu. */
    public static function nuitsTarifees(string $arrivee, string $depart, int $prixBase): array
    {
        if ($prixBase < 0) {
            throw new \InvalidArgumentException('Le prix de base ne peut pas être négatif.');
        }

        $nuits = [];
        foreach (self::saisonsDuSejour($arrivee, $depart) as $nuit) {
            $weekend = self::coefficientWeekend($nuit['date']);
            $numerateur = $prixBase * $nuit['coefficient'] * $weekend;
            $nuits[] = $nuit + [
                'coefficient_weekend' => $weekend,
                'prix' => intdiv($numerateur + 5000, 10000),
            ];
        }
        return $nuits;
    }

    /** Lit le coefficient correspondant dans la table saison. */
    private static function saisonDepuisBase(PDO $db, string $date): array
    {
        $requete = $db->prepare(
            'SELECT nom, coefficient FROM saison WHERE :mois_jour BETWEEN debut AND fin LIMIT 1'
        );
        $requete->execute(['mois_jour' => substr($date, 5)]);
        $saison = $requete->fetch();
        if ($saison === false) {
            throw new \RuntimeException("Aucune saison configurée pour la date {$date}.");
        }

        return ['nom' => $saison['nom'], 'coefficient' => (int) $saison['coefficient']];
    }
}
