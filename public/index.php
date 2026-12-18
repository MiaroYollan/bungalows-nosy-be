<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Validation;
use Bungalows\Dates;
use Bungalows\Disponibilite;
use Bungalows\Tarification;
use Bungalows\Devis;
use Bungalows\Reservation;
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
        'bonus' => null,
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

// Bonus A : première arrivée libre pour un bungalow et un nombre de nuits.
Flight::route('POST /prochaine-arrivee', function () {
    $d = Flight::request()->data;
    $idBungalow = (int) $d->id_bungalow;
    $nuits = (int) $d->nuits;
    $debut = trim((string) $d->debut_recherche);

    $erreurs = [];
    if (Dates::lire($debut) === null) {
        $erreurs[] = 'La date de début de recherche doit être une vraie date au format AAAA-MM-JJ.';
    }
    if ($nuits < 1) {
        $erreurs[] = 'Le nombre de nuits doit être au moins 1.';
    }

    $date = null;
    if ($erreurs === []) {
        $date = Disponibilite::prochaineArriveeLibre(Base::ouvrir(), $idBungalow, $nuits, $debut);
    }

    page([
        'bonus' => [
            'id_bungalow' => $idBungalow,
            'nuits' => $nuits,
            'debut' => $debut,
            'erreurs' => $erreurs,
            'date' => $date,
        ],
    ]);
});

// Contrôles de saisie R1, R3, R4, R7, disponibilité R2, puis calcul du devis (R5 à R12).
Flight::route('POST /devis', function () {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $erreurs = [];
    $devis = null;
    $detail = [];

    // R1 : si une date est invalide, seul ce refus s'affiche.
    $erreursDates = Dates::erreursSejour($saisie['arrivee'], $saisie['depart'], $jour);
    if ($erreursDates !== []) {
        $erreurs = $erreursDates;
    } else {
        $requete = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $saisie['id_bungalow']]);
        $bungalow = $requete->fetch();
        $requete->closeCursor();
        unset($requete);

        if (!$bungalow) {
            $erreurs[] = 'Le bungalow sélectionné est introuvable.';
        } else {
            // R3 et R4 : durée, adulte et capacité s'affichent ensemble s'ils se cumulent.
            $erreurs = array_merge(
                $erreurs,
                Validation::erreursDureeEtAdultes($saisie['adultes'], $saisie['arrivee'], $saisie['depart']),
                Validation::erreursCapacite($saisie['adultes'], $saisie['enfants'], (int) $bungalow['capacite'])
            );
        }

        // R7 et R2 ne sont contrôlés que si la demande est valide ; les deux refus peuvent se cumuler.
        if ($erreurs === []) {
            $erreurs = array_merge(
                $erreurs,
                Tarification::erreursSejourMinimal($saisie['arrivee'], $saisie['depart'])
            );

            if (Disponibilite::conflits(
                $db,
                $saisie['id_bungalow'],
                $saisie['arrivee'],
                $saisie['depart']
            ) > 0) {
                $erreurs[] = 'Bungalow indisponible sur cette période.';
            }
        }

        if ($erreurs === []) {
            $nuitsTarifees = Tarification::nuitsTarifees(
                $saisie['arrivee'],
                $saisie['depart'],
                (int) $bungalow['prix_base']
            );

            $contientHauteSaison = false;
            foreach ($nuitsTarifees as $nuit) {
                if ($nuit['nom'] === 'haute') {
                    $contientHauteSaison = true;
                    break;
                }
            }

            $devis = Devis::calculer($db, $saisie, $nuitsTarifees, $contientHauteSaison, $jour);
            $detail = array_map(
                fn (array $nuit): array => [
                    'date' => $nuit['date'],
                    'saison' => ucfirst($nuit['nom']),
                    'coefficient_saison' => $nuit['coefficient'],
                    'coefficient_weekend' => $nuit['coefficient_weekend'],
                    'prix' => $nuit['prix'],
                ],
                $nuitsTarifees
            );
        }
    }

    $resultat = ['erreurs' => $erreurs];
    if ($erreurs === [] && $devis !== null) {
        $resultat['lignes'] = [
            ['Nombre de nuits', (string) $devis['nuits']],
            ['Sous-total', $devis['sous_total']],
            ['Remise', $devis['remise']['libelle']],
            ['Montant de la remise', $devis['remise']['montant']],
            ['Net', $devis['net']],
            ['Taxe de séjour', $devis['taxe']],
            ['Total', $devis['total']],
            ['Acompte', $devis['acompte']],
        ];
        $resultat['detail'] = $detail;
        $resultat['reservable'] = true;
    }

    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        $ok = $erreurs === [];
        http_response_code($ok ? 200 : 422);
        header('Content-Type: application/json; charset=utf-8');
        $charge = [
            'success' => $ok,
            'message' => $ok ? 'Devis calculé.' : null,
            'errors' => $erreurs,
        ];
        if ($ok && $devis !== null) {
            $charge['devis'] = $devis;
            $charge['devis']['detail'] = array_map(
                fn (array $nuit): array => [
                    'nuit' => $nuit['date'],
                    'saison' => $nuit['saison'],
                    'coefficient_saison' => $nuit['coefficient_saison'],
                    'coefficient_weekend' => $nuit['coefficient_weekend'],
                    'prix' => $nuit['prix'],
                ],
                $detail
            );
        }
        echo json_encode($charge, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return;
    }

    page(['saisie' => $saisie, 'jour' => $jour, 'resultat' => $resultat]);
});

Flight::route('POST /reserver', function () {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $res = Reservation::reserver($db, $saisie, $jour);

    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        http_response_code($res['ok'] ? 200 : 422);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return;
    }

    if ($res['ok']) {
        $resultat = [
            'erreurs' => [],
            'lignes' => [
                ['Réservation n°', (string) $res['id']],
                ['Nombre de nuits', (string) $res['devis']['nuits']],
                ['Sous-total', $res['devis']['sous_total']],
                ['Remise', $res['devis']['remise']['libelle']],
                ['Montant de la remise', $res['devis']['remise']['montant']],
                ['Net', $res['devis']['net']],
                ['Taxe de séjour', $res['devis']['taxe']],
                ['Total', $res['devis']['total']],
                ['Acompte versé', $res['devis']['acompte']],
            ],
            'detail' => $res['detail'],
            'reservable' => false,
        ];
        $message = [
            'type' => 'ok',
            'texte' => 'Réservation enregistrée avec succès.',
        ];
    } else {
        $resultat = [
            'erreurs' => $res['erreurs'],
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
        ];
        $message = [
            'type' => 'erreur',
            'texte' => 'La réservation n’a pas été enregistrée.',
        ];
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => $resultat,
        'message' => $message,
    ]);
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
