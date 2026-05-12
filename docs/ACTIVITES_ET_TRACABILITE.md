# Activités et traçabilité

## Visibilité en temps réel

- **Réception** et **Admin Hôtel** voient **toutes les opérations en temps réel** pour leur hôtel :
  - Réservations (création, validation, check-in, check-out)
  - États des chambres (occupation, nettoyage, maintenance)
  - Actions housekeeping, buanderie, technique

- L’affichage peut être réalisé via :
  - La liste des chambres et leurs états (réception / hotel)
  - Une page **Activités** dédiée par hôtel (réception + hotel-admin), avec rafraîchissement périodique ou bouton « Actualiser » pour un effet « temps réel ».

## Pages d’activités par rôle

| Rôle            | Page d’activités | Contenu affiché |
|-----------------|------------------|-----------------|
| **Super Admin** | `/super/activity` | Toutes les activités (tous hôtels, tous modules). |
| **Housekeeping** | Historique service des étages | Uniquement les actions housekeeping (début/fin nettoyage, etc.) pour l’hôtel. |
| **Buanderie**   | Historique buanderie | Uniquement les actions linge (collectes, types de linge, etc.) pour l’hôtel. |
| **Technique**   | Historique maintenance | Uniquement les interventions techniques (états des chambres, pannes, etc.) pour l’hôtel. |
| **Réception / Admin Hôtel** | (à prévoir) | Toutes les activités de **leur hôtel** (réservations, chambres, housekeeping, buanderie, technique) pour une visibilité globale. |

## Traçabilité : nom et email

Pour **chaque opération** enregistrée :

1. **En base** (table `activity_logs`, champ `properties`) :
   - `user_name` : nom de la personne ayant effectué l’action
   - `user_email` : adresse email de cette personne  

   Le middleware `LogActivity` remplit ces champs à chaque requête loggée. Les modèles liés (ex. `RoomStateHistory` pour la maintenance) s’appuient sur la relation `user` pour afficher nom et email.

2. **À l’affichage** :
   - **Super Admin** : journal d’activité (liste + chargement AJAX) affiche **nom** et **email** de l’acteur pour chaque ligne.
   - **Housekeeping / Buanderie** : les historiques « Mes activités » affichent une colonne **Réalisé par** avec **nom** et **email**.
   - **Maintenance** : l’historique des interventions affiche **nom** et **email** de l’utilisateur ayant effectué le changement d’état.

Ainsi, réception et admin hôtel voient bien toutes les opérations (en temps réel sur les écrans prévus), et toutes les activités sont répertoriées sur les pages d’activités avec **toujours le nom et l’email** de la personne qui a effectué l’opération.
