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
}