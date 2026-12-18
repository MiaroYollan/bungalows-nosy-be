<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Validation;
use Bungalows\Dates;
use Bungalows\Disponibilite;
use Bungalows\Tarification;
use Bungalows\Annulation;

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

// Contrôles de saisie R1, R3 et R4 avant tout calcul de devis.
Flight::route('POST /devis', function () {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $erreurs = Dates::erreursSejour($saisie['arrivee'], $saisie['depart'], $jour);
    $erreurs = array_merge(
        $erreurs,
        Validation::erreursDureeEtAdultes($saisie['adultes'], $saisie['arrivee'], $saisie['depart'])
    );

    $db = Base::ouvrir();
    $requete = $db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
    $requete->execute(['id' => $saisie['id_bungalow']]);
    $bungalow = $requete->fetch();
    if (!$bungalow) {
        $erreurs[] = 'Le bungalow sélectionné est introuvable.';
    } else {
        $erreurs = array_merge(
            $erreurs,
            Validation::erreursCapacite($saisie['adultes'], $saisie['enfants'], (int) $bungalow['capacite'])
        );
    }

    if ($erreurs === []) {
        $erreurs = array_merge(
            $erreurs,
            Tarification::erreursSejourMinimal($saisie['arrivee'], $saisie['depart'])
        );
    }

    // R2 : la disponibilité n'est contrôlée que si les validations R1, R3, R4 et R7 passent.
    if ($erreurs === []) {
        if (Disponibilite::conflits(
            $db,
            $saisie['id_bungalow'],
            $saisie['arrivee'],
            $saisie['depart']
        ) > 0) {
            $erreurs[] = 'Bungalow indisponible sur cette période.';
        }
    }

    $resultat = ['erreurs' => $erreurs];
    if ($erreurs === []) {
        $resultat['lignes'] = [['Demande', 'Demande acceptable']];
    }

    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        $ok = $erreurs === [];
        http_response_code($ok ? 200 : 422);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => $ok,
            'message' => $ok ? 'Demande acceptable.' : null,
            'errors' => $erreurs,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return;
    }

    page(['saisie' => $saisie, 'jour' => $jour, 'resultat' => $resultat]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    try {
        $annulation = Annulation::annuler(Base::ouvrir(), (int) $id, jourDuFormulaire());
        $texte = sprintf(
            'Réservation annulée. Pénalité : %s Ar (%d %%); remboursement : %s Ar; reste dû : %s Ar.',
            number_format($annulation['penalite'], 0, ',', ' '),
            $annulation['pourcentage'],
            number_format($annulation['remboursement'], 0, ',', ' '),
            number_format($annulation['reste_du'], 0, ',', ' ')
        );
        page(['message' => ['type' => 'ok', 'texte' => $texte]]);
    } catch (\DomainException | \InvalidArgumentException $erreur) {
        page(['message' => ['type' => 'erreur', 'texte' => $erreur->getMessage()]]);
    }
});

Flight::start();
