# Notes du binôme

**Binôme :** ANDRIAMPARANY Manda Miaro Hanontsoa (A) et RAKOTONJANAHARY Miaro Yollan (B)
**Groupe / classe :** P18B

## Répartition du travail

| Niveau | Personne A — Manda | Personne B — Miaro |
|---|---|---|
| 1 | Validation de la demande : R1, R3 et R4 | Disponibilité : R2 |
| 2 | Saisons, week-end et séjour minimal : R5 à R7 | Remises, taxe et acompte : R8 à R12 |
| 3 | Annulation et pénalités : R13 et R14 | Réservation sûre : R15 et `concurrence.php` |

## Architecture choisie

| Classe | Rôle |
|---|---|
| `Base` | Ouvre les connexions SQLite et assure la création de la table `saison` si nécessaire. |
| `Dates` | Lecture stricte des dates, calcul des écarts et des ajouts de jours, liste des nuits. |
| `Validation` | Capacité du bungalow, présence d'au moins un adulte et durée maximale (R3, R4). |
| `Disponibilite` | Conflits avec les réservations `CONFIRMEE` et les fermetures en une requête SQL (R2) ; recherche de la prochaine arrivée libre (bonus A). |
| `Tarification` | Saison de chaque nuit, coefficient week-end, prix arrondi et séjour minimal (R5 à R7). |
| `Devis` | Remises longue durée et fidélité, taxe de séjour, total et acompte (R8 à R12). |
| `Reservation` | Réservation dans une transaction `BEGIN IMMEDIATE` avec revérification et recalcul du devis (R15). |
| `Annulation` | Palier de pénalité (R13, R14), remboursement, reste dû et annulation logique. |

## Cas limites repérés

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-2-5` ou `2027-02-30` | Refuser le format non strict ou la date inexistante | Essais CLI de `Dates::erreursSejour` : refus attendu |
| 2 | R1 | Arrivée égale à la date du jour ; départ égal à l'arrivée | Autoriser l'arrivée le jour même ; refuser un séjour de zéro nuit | Essais CLI : arrivée le jour même acceptée, départ égal refusé |
| 3 | R3 | Vanille, 2 adultes et 4 enfants ; puis 2 adultes et 5 enfants | La première demande utilise 4 places et passe ; la seconde en utilise 5 et est refusée | Essais CLI de `Validation::erreursCapacite` |
| 4 | R4 | Séjour de 30 nuits puis de 31 nuits ; zéro adulte | Autoriser 30 nuits, refuser 31 nuits et exiger au moins un adulte | Essais CLI de `Validation::erreursDureeEtAdultes` |
| 5 | R5–R6 | Nuit du 14 au 15 juillet ; vendredi 5 février | Appliquer le coefficient de la date de chaque nuit, puis la majoration du vendredi/samedi ; arrondir à l'ariary | Essais CLI : transition moyenne/haute et exemples de prix du sujet |
| 6 | R7 | 24–27 décembre ; 14–16 juillet ; 20–23 décembre | Refuser les deux premiers séjours trop courts ; accepter le dernier | Essais CLI de `Tarification::erreursSejourMinimal` |
| 7 | R13–R14 | Annulation à 14, 7 ou 5 jours ; haute saison à 13 ou 3 jours | Appliquer le palier, arrondir la pénalité sur le net et calculer remboursement/reste dû ; en haute saison, doubler les seuils | Les exemples R13 hors haute saison ont été exécutés. Les cas haute saison R14 restent à exécuter après son implémentation. |

## Table de décision de l'annulation

| Jours avant l'arrivée hors haute saison | Jours avant l'arrivée en haute saison | Pénalité |
|---|---|---:|
| 14 ou plus | 28 ou plus | 0 % |
| 7 à 13 | 14 à 27 | 30 % |
| 2 à 6 | 4 à 13 | 70 % |
| 0 ou 1, ou arrivée dépassée | 0 à 3, ou arrivée dépassée | 100 % |

La saison est déterminée par la nuit d'arrivée seulement. La pénalité est le pourcentage du net, arrondi à l'ariary le plus proche. Le remboursement vaut `max(0, versé - pénalité)` et le reste dû vaut `max(0, pénalité - versé)`.

## Réponses aux questions

1. **Chevauchement (R2 — Miaro)** — Condition unique : `arrivee1 < depart2 ET depart1 > arrivee2` (intervalles `[arrivee, depart)`). Cas : 10→14 / 14→16 : non ; 10→14 / 13→15 : oui ; 10→20 / 12→13 : oui ; 10→12 / 10→12 : oui.
2. **Arrivée le jour d'un départ (R2 — Miaro)** — La nuit s'arrête le matin du départ, donc le bungalow est libre le jour même. Exemple : un client part le 16 à 10 h, un autre arrive le 16 à 15 h (test Ylang 16→18 janvier accepté).
3. **Non cumulable / non applicable (R9, R10 — Miaro)** — Exemple C : les deux remises sont possibles, mais R10 retient la plus forte (longue durée 10 %), la fidélité 8 % est écartée. Exemple E : la fidélité n'existe pas en haute saison (R9), elle est non applicable et n'entre pas dans la comparaison.
4. **Taxe de l'exemple F (R11 — Miaro)** — 2 000 Ar × 2 adultes × 7 nuits (plafond) = 28 000 Ar.
5. **Pénalités d'annulation (R14)** — Le 14 juillet est en saison moyenne : à 13 jours de l'arrivée, le palier hors haute saison est de 7 à 13 jours, donc 30 %. Le 15 juillet est en haute saison : les seuils sont doublés et 13 jours tombe dans le palier de 4 à 13 jours, donc 70 %. Seule la nuit d'arrivée détermine le palier.
6. **Suppression d'une réservation** — Un `DELETE` effacerait l'historique de la réservation. La gérante perdrait notamment les informations sur le séjour et les montants financiers déjà enregistrés (net et somme versée), ainsi que la trace de la pénalité et du remboursement. Le statut `ANNULEE` conserve ces informations pour l'audit.
7. **Double réservation et `BEGIN IMMEDIATE` (R15 — Miaro)** — Sans verrou : A et B vérifient (0 conflit), puis insèrent tous les deux → double réservation. Avec `BEGIN IMMEDIATE` : A prend le verrou, B est refusée pendant la transaction ; après le `COMMIT` de A, B revérifie dans sa transaction et voit le conflit → refusée. Voir `concurrence.php`.

## Bogue le plus instructif

- **Symptôme** : le classement de haute saison autour du Nouvel An peut échouer.
- **Cause** : une période traversant décembre et janvier était traitée comme une seule plage avec une condition `ET` ; une date ne peut pas être à la fois après le 15 décembre et avant le 6 janvier dans la même année.
- **Correction** : les périodes de haute saison ont été séparées en deux plages dans `schema.sql` (15–31 décembre et 1–5 janvier) ; les bornes de décembre et janvier ont été vérifiées séparément.

## Bonus B — Déclencheur anti-chevauchement

- `bonus-declencheur.sql` crée un déclencheur qui annule un `INSERT` de réservation `CONFIRMEE` si une réservation confirmée du même bungalow partage au moins une nuit.
- Deux `INSERT` SQL directs ont été exécutés : le premier (10–13 février 2027) passe ; le second (12–15 février 2027) est refusé avec `CHEVAUCHEMENT`.
- Le déclencheur ne rend pas `BEGIN IMMEDIATE` inutile : il protège la règle contre tout `INSERT`, y compris hors de l'application. `BEGIN IMMEDIATE` sérialise la vérification de disponibilité et l'enregistrement dans l'application ; il évite qu'une autre réservation s'insère entre ces deux opérations. Les deux protections couvrent des chemins différents.
