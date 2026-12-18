<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class Reservation
{
    /**
     * Revalide la demande, recalcule le devis, vérifie la disponibilité
     * et enregistre la réservation dans une seule transaction verrouillée.
     */
    public static function reserver(PDO $db, array $saisie, string $jour): array
    {
        $transactionOuvree = false;

        try {
            $db->exec('BEGIN IMMEDIATE');
            $transactionOuvree = true;
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'erreurs' => ['Réservation impossible : une autre transaction est en cours.'],
            ];
        }

        try {
            $erreurs = [];
            $devis = null;
            $detail = [];

            // R1 : dates
            $erreursDates = Dates::erreursSejour($saisie['arrivee'], $saisie['depart'], $jour);
            if ($erreursDates !== []) {
                $erreurs = $erreursDates;
            } else {
                $requete = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
                $requete->execute(['id' => $saisie['id_bungalow']]);
                $bungalow = $requete->fetch();
                $requete->closeCursor();

                if (!$bungalow) {
                    $erreurs[] = 'Le bungalow sélectionné est introuvable.';
                } else {
                    // R3 et R4
                    $erreurs = array_merge(
                        $erreurs,
                        Validation::erreursDureeEtAdultes(
                            $saisie['adultes'],
                            $saisie['arrivee'],
                            $saisie['depart']
                        ),
                        Validation::erreursCapacite(
                            $saisie['adultes'],
                            $saisie['enfants'],
                            (int) $bungalow['capacite']
                        )
                    );
                }

                // R7 et R2 : uniquement si la demande est valide
                if ($erreurs === [] && $bungalow) {
                    $erreurs = array_merge(
                        $erreurs,
                        Tarification::erreursSejourMinimal($saisie['arrivee'], $saisie['depart'])
                    );

                    // Revérification de la disponibilité DANS la transaction
                    if (Disponibilite::conflits(
                        $db,
                        $saisie['id_bungalow'],
                        $saisie['arrivee'],
                        $saisie['depart']
                    ) > 0) {
                        $erreurs[] = 'Bungalow indisponible sur cette période.';
                    }
                }

                // Recalcul du devis si tout est valide
                if ($erreurs === [] && $bungalow) {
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

                    $devis = Devis::calculer(
                        $db,
                        $saisie,
                        $nuitsTarifees,
                        $contientHauteSaison,
                        $jour
                    );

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

            if ($erreurs !== [] || $devis === null) {
                $db->exec('ROLLBACK');
                $transactionOuvree = false;
                return ['ok' => false, 'erreurs' => $erreurs];
            }

            // Insertion de la réservation
            $insertion = $db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                     'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
            );

            $insertion->execute([
                'id_bungalow' => $saisie['id_bungalow'],
                'nom_client' => $saisie['nom_client'],
                'email' => $saisie['email'],
                'arrivee' => $saisie['arrivee'],
                'depart' => $saisie['depart'],
                'adultes' => $saisie['adultes'],
                'enfants' => $saisie['enfants'],
                'net' => $devis['net'],
                'taxe' => $devis['taxe'],
                'verse' => $devis['acompte'],
                'cree_le' => $jour,
            ]);

            $id = (int) $db->lastInsertId();

            $db->exec('COMMIT');
            $transactionOuvree = false;

            return [
                'ok' => true,
                'erreurs' => [],
                'id' => $id,
                'devis' => $devis,
                'detail' => $detail,
            ];
        } catch (Throwable $e) {
            if ($transactionOuvree) {
                try {
                    $db->exec('ROLLBACK');
                } catch (Throwable $ignore) {
                }
            }

            return [
                'ok' => false,
                'erreurs' => ['La réservation n’a pas pu être enregistrée.'],
            ];
        }
    }
}