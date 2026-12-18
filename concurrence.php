<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\Reservation;

function connexionConcurrence(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0'); // échoue vite si la base est verrouillée
    return $db;
}

function saisieConcurrence(string $email, string $arrivee, string $depart): array
{
    return [
        'id_bungalow' => 1,
        'nom_client' => 'Concurrence',
        'email' => $email,
        'arrivee' => $arrivee,
        'depart' => $depart,
        'adultes' => 2,
        'enfants' => 0,
    ];
}

$chemin = sys_get_temp_dir() . '/bungalows-concurrence-' . getmypid() . '.sqlite';
@unlink($chemin);

$init = new PDO('sqlite:' . $chemin);
$init->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$init->exec(file_get_contents(__DIR__ . '/schema.sql'));
$init->exec(file_get_contents(__DIR__ . '/seed.sql'));
$init = null;

$jour = '2026-12-18';

$sqlInsertion = "INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
     statut, net, taxe, verse, cree_le)
    VALUES (1, 'Concurrence', :email, :arrivee, :depart, 2, 0,
            'CONFIRMEE', 360000, 12000, 108000, :cree_le)";

echo "=== (a) Sans verrou : double réservation ===\n";

$dbA = connexionConcurrence($chemin);
$dbB = connexionConcurrence($chemin);

$arrivee = '2027-05-10';
$depart = '2027-05-13';

echo 'Contrôle A : ' . Disponibilite::conflits($dbA, 1, $arrivee, $depart) . " conflit(s)\n";
echo 'Contrôle B : ' . Disponibilite::conflits($dbB, 1, $arrivee, $depart) . " conflit(s)\n";

foreach ([['a@exemple.mg', $dbA], ['b@exemple.mg', $dbB]] as [$email, $db]) {
    $st = $db->prepare($sqlInsertion);
    $st->execute([
        'email' => $email,
        'arrivee' => $arrivee,
        'depart' => $depart,
        'cree_le' => $jour,
    ]);
}

$nb = (int) $dbA->query(
    "SELECT COUNT(*) FROM reservation
      WHERE arrivee = '{$arrivee}' AND depart = '{$depart}'
        AND email IN ('a@exemple.mg', 'b@exemple.mg')"
)->fetchColumn();

echo "Réservations confirmées sur la même période : $nb\n\n";

echo "=== (b) Avec BEGIN IMMEDIATE : la seconde est refusée ===\n";

$dbA = connexionConcurrence($chemin);
$dbB = connexionConcurrence($chemin);

$arrivee = '2027-06-10';
$depart = '2027-06-13';
$saisieB = saisieConcurrence('d@exemple.mg', $arrivee, $depart);

// A simule la première réservation en cours : transaction ouverte, pas encore de COMMIT.
$dbA->exec('BEGIN IMMEDIATE');
echo 'A : conflits = ' . Disponibilite::conflits($dbA, 1, $arrivee, $depart) . "\n";

$st = $dbA->prepare($sqlInsertion);
$st->execute([
    'email' => 'c@exemple.mg',
    'arrivee' => $arrivee,
    'depart' => $depart,
    'cree_le' => $jour,
]);
echo "A : BEGIN IMMEDIATE ouvert, insertion faite, pas encore de COMMIT\n";

$resB = Reservation::reserver($dbB, $saisieB, $jour);
echo 'B pendant la transaction de A : ' . ($resB['ok'] ? 'ACCEPTÉE' : 'REFUSÉE') . "\n";
echo '  ' . implode(' | ', $resB['erreurs']) . "\n";

$dbA->exec('COMMIT');
echo "A : COMMIT\n";

$resB2 = Reservation::reserver($dbB, $saisieB, $jour);
echo 'B après le COMMIT de A : ' . ($resB2['ok'] ? 'ACCEPTÉE' : 'REFUSÉE') . "\n";
echo '  ' . implode(' | ', $resB2['erreurs']) . "\n";

@unlink($chemin);