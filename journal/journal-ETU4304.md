# Journal de bord individuel (exemple rempli)

**Nom et prénom :** RAKOTONJANAHARY Miaro Yollan
**Numéro étudiant :** ETU4304
**Binôme avec :** ANDRIMAPARANY Manda Miaro Hanontsoa (ETU4180)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h41 | 1 | Condition de chevauchement entre deux périodes (R2)(Requête SQL de disponibilité) | `412a764` | Tableau à la main : 4 cas sur 4 | Dessin de deux segments fait sur papier avant de coder |
| 2 | 18/12 12h08 | 1 | R1 + R2(demande + disponibilite) Réservations confirmées/indisponible | `2c167e0` | Ylang 13 → 15 janvier : refus |  |
| 3 | 18/12 13h14 | 2 | Remise de longue durée (R8) (fonction) | `a4b5efa` | B : 7 nuits → 10 % (133 200) ; F : 14 nuits → 15 % (555 000) | Seuils inclusifs : 7 nuits et 14 nuits |
| 4 | 18/12 13h23 | 2 | Remise de fidélité (R9) (fonction) | `12e1d40` | D : `faly@exemple.mg` → 8 % ; D2 : `rakoto@exemple.mg` → 5 % ; client inconnu → 0 % | Seuls les séjours CONFIRMEE avec depart <= jour comptent |
| 5 | 18/12 13h23 | 2 | Choisir la remise la plus forte (R10) | `c75c491` | C : longue durée 10 % retenue contre fidélité 8 % ; D : fidélité 8 % retenue (longue durée 0 %) | En cas d'égalité, la longue durée est retenue |
| 6 | 18/12 14h10 | 2 | Remises, non-cumul, fidélité (R8 à R10) | `c75c491` | Exemples C, D, D2, E | Fidélité absente en haute saison, testée sur E |
| 7 | 18/12 14h00 | 2 | Taxe et acompte (R11, R12) | `0b2cbc4` | F : taxe 28 000 ; G : acompte = net 2 340 000 ; H : taxe 24 000, acompte 519 000 | Taxe plafonnée aux 7 premières nuits ; acompte arrondi au millier supérieur |
| 8 | 18/12 14h40 | 2 | fixe affichage | `92d8970` |  |  |
| 9 | 18/12 15h40 | 2 | reservaation + reservation simultane | `a2e23c6` | concurrence.php |  |
| 10 | 18/12 16h20 | 2 | Bonus A | `88c198d` | Ylang 2 nuits dès 10/01/2027 → 16/01/2027 ; Ylang 2 nuits dès 01/01/2027 → 01/01/2027 ; Vanille 3 nuits dès 27/02/2027 → 08/03/2027 ; fermeture d'un an → aucune |  |


## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `91d2e6c` | Le contrôle de date mélange lecture et règle métier : séparer | `2a6b9c0` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `2c167e0` |
| 2 | `niveau-2` | `dc0ea9a` |
| 3 | `niveau-3` | `880e21a` |