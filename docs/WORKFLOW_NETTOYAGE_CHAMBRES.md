# Workflow – Nettoyage des chambres

## Qui fait quoi

### 1. Nettoyage **après départ** (post-checkout)

| Rôle | Action | Où (route / page) |
|------|--------|--------------------|
| **Réception** | Check-out client → libère la chambre | Réception (check-out) |
| **Système** | Événement `RoomReleased` → chambre en `occupation_state = released`, `cleaning_state = pending`, création d’une tâche Housekeeping (type `cleaning`) | Listener `CreateCleaningTaskOnRoomReleased` |
| **Admin hôtel** | **Assigne** les chambres « en attente » à un agent housekeeping | `/hotel/assignations-nettoyage` ou `/hotel/cleaning-assignments` → `CleaningAssignmentController` |
| **Agent housekeeping** | Voit ses chambres assignées + chambres non assignées (fallback « Prendre en charge ») | `/housekeeping/rooms` → `Housekeeping\RoomController@index` |
| **Agent housekeeping** | Démarrer le nettoyage → checklist → Terminer | Même page + `/housekeeping/rooms/{id}/checklist` |
| **Agent housekeeping** | Marquer la chambre **Disponible** ou **Signaler panne** | Chambres « Prêtes » sur `/housekeeping/rooms` |

**Principe :** Seules les chambres **libérées** (post check-out) passent en « à nettoyer ». C’est l’**admin hôtel** qui assigne les chambres aux agents (Axe 5). Les agents peuvent aussi **prendre en charge** une chambre non assignée (bouton « Prendre en charge »).

---

### 2. Nettoyage **en séjour** (client présent)

| Rôle | Action | Où (route / page) |
|------|--------|--------------------|
| **Agent housekeeping** | Liste des chambres **occupées** (résa checked_in, dates du jour) | `/housekeeping/daily-cleaning` → `RoomController@dailyCleaning` |
| **Agent housekeeping** | Démarrer / Terminer un **passage en séjour** | Même page, POST `start-in-stay-cleaning` / `complete-in-stay-cleaning` |

**Principe :** Le nettoyage en séjour ne change **pas** l’état de la chambre (elle reste `occupied`). Une tâche `HousekeepingTask` de type `in_stay` est créée/mise à jour pour suivi (passage du jour). Aucune assignation préalable par l’admin : l’agent choisit directement les chambres à passer.

---

## États de la chambre (rappel)

- **Post check-out :** `occupation_state = released` → `cleaning_state = pending` → (optionnel) `assigned` → `in_progress` → `done` → puis **Prête** (ready). Ensuite soit **Disponible** (`free` + `none`), soit **Panne** (`technical_state = issue`).
- **En séjour :** la chambre reste `occupation_state = occupied` ; seules les tâches « passage en séjour » sont suivies.

---

## Routes utilisées (sans tout casser)

- **Hotel Admin – Assignation :**  
  `GET /hotel/assignations-nettoyage` → même contenu que `GET /hotel/cleaning-assignments` (liste chambres en attente / assignées / en cours, assigner, désassigner, force-complete).  
  Sidebar et dashboard hotel pointent vers `hotel.assignations-nettoyage.index`.

- **Housekeeping – Chambres à nettoyer (post départ) :**  
  `GET /housekeeping/rooms` → liste par statut (pending, assigned, in_progress) + chambres prêtes (Disponible / Panne).

- **Housekeeping – Nettoyage en séjour :**  
  `GET /housekeeping/daily-cleaning` → chambres occupées aujourd’hui + démarrage / fin de passage.

- **Housekeeping – Dashboard :**  
  Liens vers `housekeeping.rooms.index` (chambres à nettoyer) et `housekeeping.daily-cleaning.index` (passage en séjour).
