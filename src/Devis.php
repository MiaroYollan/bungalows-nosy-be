<?php
declare(strict_types=1);

namespace Bungalows;

final class Devis
{
    public static function calculer(array $saisie): array
    {
        return ['nuits' => Tarification::saisonsDuSejour($saisie['arrivee'], $saisie['depart'])];
    }
}
