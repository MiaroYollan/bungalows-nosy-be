# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

| Classe | Rôle |
|---|---|
| `Disponibilite` | Compte en une requête SQL les réservations confirmées et fermetures en conflit (R2). |
| `Devis` | Calcule les remises, la taxe de séjour, le total et l'acompte (R8 à R12). |
| `Reservation` | Enregistre une réservation dans une transaction `BEGIN IMMEDIATE` avec revérification et recalcul (R15). |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. **Chevauchement (R2 — Miaro)** — Condition unique : `arrivee1 < depart2 ET depart1 > arrivee2` (intervalles `[arrivee, depart)`). Cas : 10→14 / 14→16 : non ; 10→14 / 13→15 : oui ; 10→20 / 12→13 : oui ; 10→12 / 10→12 : oui.
2. **Arrivée le jour d'un départ (R2 — Miaro)** — La nuit s'arrête le matin du départ, donc le bungalow est libre le jour même. Exemple : un client part le 16 à 10 h, un autre arrive le 16 à 15 h (test Ylang 16→18 janvier accepté).
3. **Non cumulable / non applicable (R9, R10 — Miaro)** — Exemple C : les deux remises sont possibles, mais R10 retient la plus forte (longue durée 10 %), la fidélité 8 % est écartée. Exemple E : la fidélité n'existe pas en haute saison (R9), elle est non applicable et n'entre pas dans la comparaison.
4. **Taxe de l'exemple F (R11 — Miaro)** — 2 000 Ar × 2 adultes × 7 nuits (plafond) = 28 000 Ar.
5. **Pénalités d'annulation** — À compléter par Manda (partie annulation).
6. **Suppression d'une réservation** — À compléter par Manda (partie annulation).
7. **Double réservation et `BEGIN IMMEDIATE` (R15 — Miaro)** — Sans verrou : A et B vérifient (0 conflit), puis insèrent tous les deux → double réservation. Avec `BEGIN IMMEDIATE` : A prend le verrou, B est refusée pendant la transaction ; après le `COMMIT` de A, B revérifie dans sa transaction et voit le conflit → refusée. Voir `concurrence.php`.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
