# Journal d'usage de l'IA individuel

**Nom et prénom :** ANDRIAMPARANY Manda Miaro Hanontsoa
**Numéro étudiant :** ETU004180
**Binôme avec :** RAKOTONJANAHARY Miaro Yollan (ETU004304)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 15h21 | Codex, GPT-6 | Implémenter R14 en utilisant la saison de la nuit d'arrivée pour doubler les seuils | Gardée | Seuils haute saison ajoutés dans `Annulation.php` | Essais haute saison à lancer après l'implémentation | `e1f3e4f` |
| 2 | 15h34 | Codex, GPT-6 | Implémenter l'annulation logique et la route `POST /annuler/@id` | Gardée | Mise à jour de la réservation existante, avec refus des identifiants inconnus ou déjà annulés et des séjours terminés | Tests d'annulation non exécutés | `be400ca` |
| 3 | 16h16 | Codex, GPT-6 | Ajouter le déclencheur Bonus B à `schema.sql` et aux bases existantes | Gardée | Déclencheur SQLite ajouté au schéma, migration idempotente dans `Base.php` | Deux `INSERT` directs validés avec le fichier de déclencheur; intégration au schéma à revalider | À renseigner après commit |

## Bilan personnel

1. L'IA a proposé `<=` pour le chevauchement. Je l'ai repéré avec le tableau fait à la main avant de coder : le cas « 10 → 14 et 14 → 16 » devait donner « pas de chevauchement ».
2. J'ai compris pourquoi la comparaison de textes `AAAA-MM-JJ` fonctionne pour les dates.
3. R14 : seule la nuit d'arrivée décide de la saison de l'annulation, pas le reste du séjour.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
