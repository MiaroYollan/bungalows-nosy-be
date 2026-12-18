<?php
declare(strict_types=1);

namespace Bungalows;
use PDO;

final class Devis
{
    public function index(){
        echo "Hello from Devis class!";
    }

    public static function calculer(
        PDO $db,
        array $saisie,
        array $detailNuits,
        bool $contientHauteSaison,
        string $jour
    ): array {
        $nuits = count($detailNuits);
        $sousTotal = array_sum(array_column($detailNuits, 'prix'));

        $remise = self::choisirRemise(
            $db,
            $saisie['email'],
            $nuits,
            $sousTotal,
            $contientHauteSaison,
            $jour
        );

        $net = $sousTotal - $remise['montant'];
        $taxe = self::taxeSejour((int) $saisie['adultes'], $nuits);
        $total = $net + $taxe;
        $acompte = self::acompte($net, $saisie['arrivee'], $jour);

        return [
            'nuits'      => $nuits,
            'sous_total' => $sousTotal,
            'remise'     => $remise,
            'net'        => $net,
            'taxe'       => $taxe,
            'total'      => $total,
            'acompte'    => $acompte,
        ];
    }

    public static function remiseLongueDuree(int $nuits): array
    {
        if ($nuits >= 14) {
            return ['pourcentage' => 15, 'libelle' => 'longue durée 15 %'];
        }

        if ($nuits >= 7) {
            return ['pourcentage' => 10, 'libelle' => 'longue durée 10 %'];
        }

        return ['pourcentage' => 0, 'libelle' => 'aucune'];
    }

    public static function remiseFidelite(
        PDO $db,
        string $email,
        string $jour,
        bool $contientHauteSaison
    ): array {
        if ($contientHauteSaison) {
            return ['pourcentage' => 0, 'libelle' => 'aucune (haute saison)'];
        }

        $email = strtolower(trim($email));

        $sql = "
            SELECT COUNT(*)
            FROM reservation
            WHERE statut = 'CONFIRMEE'
            AND depart <= :jour
            AND LOWER(TRIM(email)) = :email
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            'jour' => $jour,
            'email' => $email,
        ]);

        $termines = (int) $stmt->fetchColumn();

        if ($termines >= 5) {
            return ['pourcentage' => 8, 'libelle' => 'fidélité 8 %'];
        }

        if ($termines >= 2) {
            return ['pourcentage' => 5, 'libelle' => 'fidélité 5 %'];
        }

        return ['pourcentage' => 0, 'libelle' => 'aucune'];
    }

    public static function choisirRemise(
        PDO $db,
        string $email,
        int $nuits,
        int $sousTotal,
        bool $contientHauteSaison,
        string $jour
    ): array {
        $longue = self::remiseLongueDuree($nuits);
        $fidelite = self::remiseFidelite($db, $email, $jour, $contientHauteSaison);

        if ($longue['pourcentage'] >= $fidelite['pourcentage']) {
            $choisie = $longue;
        } else {
            $choisie = $fidelite;
        }

        $choisie['montant'] = intdiv(
            $sousTotal * $choisie['pourcentage'] + 50,
            100
        );

        return $choisie;
    }

    public static function taxeSejour(int $adultes, int $nuits): int
    {
        return 2000 * $adultes * min($nuits, 7);
    }

    public static function acompte(int $net, string $arrivee, string $jour): int
    {
        // Arrivée dans moins de 7 jours : net entier.
        if (Dates::ecartJours($jour, $arrivee) < 7) {
            return $net;
        }

        // 30 % du net, arrondi au millier supérieur.
        $acompte = intdiv($net * 30 + 99999, 100000) * 1000;

        // Ne jamais dépasser le net.
        return min($net, $acompte);
    }
}
