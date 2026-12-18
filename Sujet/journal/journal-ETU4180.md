# Journal de bord individuel (exemple rempli)

**Nom et prénom :** ANDRIAMPARANY Manda Miaro Hanontsoa
**Numéro étudiant :** ETU004180
**Binôme avec :** RAKOTONJANAHARY Miaro Yollan (ETU004304)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h45 | 1 | Validation des donnees envoyee a chaque demande de devis (R1,R3,R4) | `472ad58` | petit message dans la console du navigateur |  |
| 2 | 18/12 12h02 | 1 | Ajoute de validation au routes | `f2d9b80` |  |  |
| 3 | 18/12 13h36 | 2 | Saisons par nuit (R5) et majoration du week-end avec arrondi du prix (R6) | `59d08be` | Non exécuté pendant cette séance | Les coefficients sont lus dans `schema.sql` ; vendredi et samedi : 120 %, combiné au coefficient de saison |
| 4 | 18/12 13h47 | 2 | Séjour minimal selon la période (R7) | `066a87b` | Basse saison : 1 nuit ; haute saison : 2 nuits refusées et 3 acceptées ; fêtes : 4 nuits refusées et 5 acceptées ; arrivée le 1er janvier : minimum de 5 nuits | Les bornes sont testées sur les nuits du séjour : arrivée incluse, départ exclu |
| 5 | 18/12 15h07 | 3 | Calcul de la pénalité, du remboursement et du reste dû (R13) | `8109f4f` | Arrivée le 10 janvier : annulation à 14, 7 et 5 jours; arrivée déjà dépassée | Exemples hors haute saison du TP vérifiés; le doublement des seuils en haute saison relève de R14 |
| 6 | 18/12 15h21 | 3 | Seuils de pénalité doublés en haute saison selon la nuit d'arrivée (R14) | `e1f3e4f` | Exemples haute saison du TP : non exécutés après l'implémentation | Seule la saison de la nuit d'arrivée détermine les seuils |
| 7 | 18/12 15h34 | 3 | Annulation logique et route `POST /annuler/@id` | `be400ca` | Non exécuté | La ligne est conservée; le statut, la pénalité, le remboursement et la date d'annulation sont enregistrés |
| 8 | 18/12 16h16 | Bonus | Ajout du déclencheur anti-chevauchement à `schema.sql` | À renseigner après commit | Deux `INSERT` directs : le premier passe, le second chevauchant est refusé | Le déclencheur est aussi appliqué aux bases existantes par `Base`; intégration au schéma à revalider |


## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `b73c0d8` | La requête compte deux fois les fermetures qui touchent une réservation | `7d8e3f4` |
| 2 | `3b5a8f1` | Le pourcentage de fidélité est écrit en dur à deux endroits | `f6e07c3` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `2a5b431` |
| 2 | `niveau-2` | `dc0ea9a` |
| 3 | `niveau-3` | `3f3ed4d` |
