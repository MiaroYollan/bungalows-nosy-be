<?php
declare(strict_types=1);

namespace Bungalows;
use PDO;

class Devis
{
    public function index(){
        echo "Hello from Devis class!";
    }
    public static function calculer(array $saisie): array
    {
        // Logique de calcul du devis
        return [];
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
}