<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::route('POST /devis', function () {
    $db = Base::ouvrir();
    $saisie = demande();
    $erreurs = [];

    // 1. Contrôles R1, R3, R4 (code du binôme / niveau 1)
    //    $demandeValide doit être vrai si les dates sont valides.
    //    Vérifie aussi que le bungalow existe (id inconnu -> refus).

    // 2. Disponibilité (R2), uniquement si la demande est valide
    if ($demandeValide) {
        if (Disponibilite::conflits(
            $db,
            $saisie['id_bungalow'],
            $saisie['arrivee'],
            $saisie['depart']
        ) > 0) {
            $erreurs[] = 'Bungalow indisponible sur cette période.';
        }
    }

    page([
        'saisie'   => $saisie,
        'resultat' => [
            'erreurs'    => $erreurs,
            'lignes'     => [],
            'detail'     => [],
            'reservable' => false,
        ],
        'message' => null,
    ]);
});

Flight::start();
