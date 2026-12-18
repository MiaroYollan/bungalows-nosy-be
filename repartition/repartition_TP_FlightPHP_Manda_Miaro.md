# Répartition du TP Flight PHP — Bungalows de Nosy Be

**Binôme : Manda et Miaro**

- **Personne A : Manda**
- **Personne B : Miaro**

Cette répartition suit l'organisation par niveaux du sujet original. Chaque personne développe une partie indépendante, puis les deux membres effectuent une relecture croisée avant de passer au niveau suivant.

---

## Niveau 1 — Disponibilité et validation

**Objectif :** refuser les demandes impossibles ou incohérentes.

### Manda — Validation de la demande

À réaliser :

- [x] **R1 — Dates :**
  - vérifier le format `AAAA-MM-JJ` ;
  - vérifier que les dates existent réellement ;
  - refuser une arrivée dans le passé ;
  - exiger un départ strictement après l'arrivée.
- [x] **R3 — Capacité :**
  - calculer `adultes + ceil(enfants / 2)` ;
  - refuser si le nombre de places nécessaires dépasse la capacité du bungalow.
- [x] **R4 — Durée et adultes :**
  - exiger au moins un adulte ;
  - limiter le séjour à 30 nuits maximum.

**Livrable proposé :** `src/Validation.php`

### Miaro — Disponibilité

À réaliser :

- [ ] **R2 — Chevauchement :**
  - détecter les séjours ayant au moins une nuit en commun ;
  - autoriser une arrivée le jour du départ d'une autre réservation ;
  - seules les réservations `CONFIRMEE` bloquent le bungalow ;
  - les périodes de fermeture bloquent également le bungalow.
- [ ] Prévoir la possibilité d'ignorer une réservation précise (utile lors d'une modification).
- [ ] Effectuer le contrôle avec une seule requête SQL paramétrée, sans parcourir toutes les réservations en PHP.

**Livrable proposé :** `src/Disponibilite.php`

### Vérification commune du niveau 1

- [ ] Intégrer les contrôles à la route `POST /devis`.
- [ ] Tester les cas fournis dans le sujet, notamment les capacités, les dates invalides, les chevauchements et les fermetures.
- [ ] Faire une relecture croisée du code.

**Références dans le sujet original :** R1 à R4, section « Niveau 1 : disponibilité et validation », jeux d'essai du niveau 1.

---

## Niveau 2 — Tarification

**Objectif :** calculer un devis complet, avec les remises, la taxe et l'acompte.

### Manda — Prix des nuits et séjour minimal

À réaliser :

- [x] **R5 — Saisons :**
  - haute saison : 150 % ;
  - moyenne saison : 120 % ;
  - basse saison : 100 % ;
  - déterminer la saison pour chaque nuit du séjour.
- [x] **R6 — Week-end :**
  - majoration de 20 % les vendredis et samedis ;
  - multiplier le coefficient week-end par celui de la saison ;
  - arrondir le prix de chaque nuit à l'ariary le plus proche.
- [x] **R7 — Séjour minimal :**
  - 5 nuits si le séjour comprend une nuit entre le 24 décembre et le 1er janvier inclus ;
  - sinon 3 nuits si le séjour comprend au moins une nuit de haute saison ;
  - sinon 1 nuit.

**Livrable proposé :** `src/Tarification.php`

### Miaro — Remises, taxe et acompte

À réaliser :

- [ ] **R8 — Remise de longue durée :**
  - 10 % à partir de 7 nuits ;
  - 15 % à partir de 14 nuits.
- [ ] **R9 — Remise de fidélité :**
  - 5 % à partir de 2 séjours terminés ;
  - 8 % à partir de 5 séjours terminés ;
  - aucune remise de fidélité si au moins une nuit est en haute saison ;
  - identifier le client par son courriel, sans tenir compte des majuscules ni des espaces autour.
- [ ] **R10 — Choix de la remise :**
  - ne jamais cumuler les remises ;
  - retenir la remise la plus élevée ;
  - en cas d'égalité, retenir la remise de longue durée.
- [ ] **R11 — Taxe de séjour :**
  - 2 000 Ar par adulte et par nuit ;
  - compter uniquement les 7 premières nuits ;
  - les enfants sont exonérés ;
  - la taxe n'est pas remisée et se paie sur place.
- [ ] **R12 — Acompte :**
  - calculer 30 % du net, hors taxe ;
  - arrondir au millier d'ariary supérieur ;
  - ne pas dépasser le net ;
  - exiger le net entier si l'arrivée est dans moins de 7 jours.

**Livrable proposé :** `src/Devis.php`

### Dépendance à régler avant le développement

Miaro a besoin des prix calculés par Manda. Avant de coder, les deux personnes doivent convenir ensemble :

- du nom de la méthode qui calcule les prix des nuits ;
- des paramètres attendus ;
- du format des données retournées (par exemple, une liste de nuits avec leur date et leur prix).

### Vérification commune du niveau 2

- [ ] Compléter la route `POST /devis`.
- [ ] Afficher le nombre de nuits, le détail nuit par nuit, le sous-total, la remise, le net, la taxe, le total et l'acompte.
- [ ] Vérifier les jeux d'essai A à H du sujet.
- [ ] Tester les durées minimales.
- [ ] Faire une relecture croisée du code.

**Références dans le sujet original :** R5 à R12, section « Niveau 2 : tarification », jeux d'essai du niveau 2.

---

## Niveau 3 — Annulation et réservation sûre

**Objectif :** enregistrer les réservations, gérer les annulations et empêcher les doubles réservations.

### Manda — Annulation

À réaliser :

- [x] **R13 — Pénalité :**
  - 0 % si l'annulation est suffisamment anticipée ;
  - 30 % selon le palier prévu ;
  - 70 % selon le palier prévu ;
  - 100 % au dernier palier ou si l'arrivée est dépassée ;
  - calculer la pénalité sur le net ;
  - calculer le remboursement et le reste dû.
- [x] **R14 — Haute saison :**
  - si la nuit d'arrivée est en haute saison, doubler les seuils en jours ;
  - seule la nuit d'arrivée détermine cette règle.
- [ ] Implémenter l'annulation logique :
  - conserver la ligne dans la base ;
  - passer le statut à `ANNULEE` ;
  - enregistrer la pénalité, le remboursement et la date d'annulation.
- [ ] Refuser l'annulation d'une réservation inconnue, déjà annulée ou dont le séjour est terminé.

**Livrable proposé :** `src/Annulation.php`

### Miaro — Réservation sécurisée

À réaliser :

- [ ] Ajouter la route `POST /reserver`.
- [ ] Refaire tous les contrôles et recalculer le devis avant l'enregistrement.
- [ ] **R15 — Transaction SQLite :**
  - démarrer avec `BEGIN IMMEDIATE` ;
  - revérifier la disponibilité dans la transaction ;
  - insérer la réservation si elle est disponible ;
  - terminer par `COMMIT` en cas de succès ;
  - effectuer `ROLLBACK` en cas d'erreur ou d'exception.
- [ ] Enregistrer le net, la taxe et l'acompte (considéré comme somme versée).
- [ ] Créer `concurrence.php` avec deux connexions SQLite pour démontrer le risque de double réservation sans verrou et le blocage avec la méthode sécurisée.

**Livrables proposés :** `src/Reservation.php` et `concurrence.php`

### Vérification commune du niveau 3

- [ ] Intégrer la route `POST /reserver`.
- [ ] Intégrer la route `POST /annuler/@id`.
- [ ] Vérifier les exemples d'annulation du sujet, en basse et en haute saison.
- [ ] Vérifier qu'une réservation annulée ne bloque plus le bungalow.
- [ ] Vérifier qu'une réservation annulée ou future ne compte pas comme séjour terminé.
- [ ] Tester deux réservations successives du même séjour.
- [ ] Faire une relecture croisée du code.

**Références dans le sujet original :** R13 à R15, section « Niveau 3 : annulation et réservation sûre », jeux d'essai du niveau 3.

---

## Travail commun et livraison

Les tâches suivantes sont réalisées ensemble :

- [ ] Intégrer les routes dans `public/index.php`.
- [ ] Vérifier que les classes de `src/` respectent l'espace de noms `Bungalows`.
- [ ] Garder les routes courtes : les règles métier restent dans les classes.
- [ ] Compléter `NOTES.md` avec :
  - la répartition du travail ;
  - l'architecture retenue ;
  - au moins 5 cas limites ;
  - la table de décision des pénalités d'annulation ;
  - les réponses aux questions 1 à 7 ;
  - un bogue instructif rencontré.
- [ ] Ajouter les captures d'écran demandées : un devis, un refus, une réservation et une annulation.
- [ ] Vérifier que tous les commits sont poussés sur le dépôt public.

## Journaux individuels obligatoires

Chaque membre doit tenir ses propres journaux dans `journal/`.

### Manda

- `journal/journal-ETU<numéro>.md`
- `journal/journal-ia-ETU<numéro>.md`

### Miaro

- `journal/journal-ETU<numéro>.md`
- `journal/journal-ia-ETU<numéro>.md`

Pour chaque tâche :

- faire au moins un commit avec un message clair en français ;
- noter la date, le niveau, la tâche, le hash du commit et le jeu d'essai vérifié ;
- déclarer l'utilisation de l'IA dans le journal IA ;
- effectuer une relecture croisée avant de passer au niveau suivant.

À la fin de chaque niveau, créer et pousser le tag correspondant : `niveau-1`, `niveau-2` et `niveau-3`.

---

## Récapitulatif

| Niveau | Manda (Personne A) | Miaro (Personne B) |
|---|---|---|
| 1 | Validation — `Validation.php` | Disponibilité — `Disponibilite.php` |
| 2 | Saisons, week-end, séjour minimal — `Tarification.php` | Remises, taxe, acompte — `Devis.php` |
| 3 | Annulation — `Annulation.php` | Réservation sûre — `Reservation.php`, `concurrence.php` |

**Point important :** au niveau 2, Manda et Miaro doivent définir ensemble l'interface entre `Tarification.php` et `Devis.php` avant de commencer leurs développements respectifs.
