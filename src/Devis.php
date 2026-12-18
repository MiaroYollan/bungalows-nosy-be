<?php
declare(strict_types=1);

namespace Bungalows;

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
}