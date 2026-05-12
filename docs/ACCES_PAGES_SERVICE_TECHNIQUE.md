Vue d’ensemble rapide
En croisant la spec v2 et l’état actuel du code :

Axe 2 (criticité des pannes) : en grande partie en place (colonnes, criticité affichée, notif réception), mais job d’escalade + stats avancées restent à faire.
Axe 5 (assignation chambres) : cœur fonctionnel déjà implémenté (tables, modèles, service, assignation admin, fallback “Prendre en charge”, état ASSIGNEE via cleaning_state), mais quelques écarts avec la spec (vue tablette, statut agent, propreté des états, etc.).
Axe 1 / 3 / 4 : checklist, rapport journalier et dashboard maintenance enrichi sont très peu ou pas implémentés.
UI / accès : sidebars et boutons sont globalement là, mais il reste des soucis d’accès (404 / rôles / env) à fiabiliser.
Je te propose une todo-list “pro” par phases, pour dérouler proprement.

Phase 0 – Environnement & accès (pré‑requis)
[À vérifier] Codebase unique & serveur

S’assurer que le serveur qui répond est bien lancé dans C:\wamp64\www\hotelpro (et pas une autre copie type hotelpro-reception-main).
Nettoyer caches Laravel (php artisan optimize:clear) et vérifier php artisan route:list correspond bien à ce dépôt.
[À vérifier] Base de données & migrations

Vérifier .env (DB_CONNECTION, chemin SQLite ou MySQL, pas d’anciens chemins K:\hotelpro-reception-main).
Lancer php artisan migrate et confirmer la présence des tables : cleaning_sessions, room_assignments, colonnes pannes (criticité, timestamps) etc.
[À vérifier] Rôles & modules

Vérifier que les rôles et permissions sont bien seedés (RolesAndAdminSeeder).
Vérifier dans hotel->settings['modules'] que housekeeping et laundry sont activés (ou laisser les valeurs par défaut de SettingsResolver).
Phase 1 – Axe 2 : Criticité des pannes (consolider)
[OK / À vérifier] Colonnes pannes

Confirmer en BDD que les colonnes de la spec sont bien là (criticality, declared_at, first_action_at, escalation_sent_at, resolved_at, et plus tard technician_id, resolution_notes, duration_minutes).
[OK partiel] Formulaire de déclaration de panne

Vérifier que la criticité (low/medium/critical) est obligatoire côté form + validation.
Vérifier que la valeur est bien enregistrée et affichée (badges couleur + éventuellement compteur de temps).
[À faire] Job d’escalade automatique

Créer un Scheduled Job (hourly) qui :
recherche les pannes non prises en charge selon les délais de la spec par criticité,
envoie les notifications d’escalade (hotel-admin, maintenance, direction) avec la bonne fréquence,
marque escalation_sent_at et éventuellement trace les rappels.
[À faire / plus tard Axe 4] Vue technicien enrichie & stats direction

Reprendre la liste des pannes pour trier par criticité + ancienneté, afficher compteur temps.
Ajouter onglet “Historique des pannes” sur la fiche chambre.
Créer la page de stats mensuelles (graphiques / KPIs) + exports.
Phase 2 – Axe 5 : Assignation des chambres (finaliser)
2.1 – Modèle & états chambre
[OK] Tables & modèles

cleaning_sessions, room_assignments, CleaningSession, RoomAssignment, CleaningAssignmentService.
[OK partiel] États de nettoyage & mapping

Actuellement : cleaning_state → pending / assigned / in_progress / done + getGlobalStatus() qui retourne assigned, etc.
À améliorer :
Documenter clairement le mapping avec la spec (EN_ATTENTE_NETTOYAGE / ASSIGNEE / EN_COURS_NETTOYAGE / EN_ATTENTE_MAINTENANCE / EN_MAINTENANCE / DISPONIBLE) et harmoniser les labels front.
Vérifier que les écrans réception & housekeeping affichent des libellés cohérents avec la spec (pas des termes “internes”).
[OK] Historique d’état

RoomStateHistory est utilisé pour tracer les transitions (libération → pending, assignation, désassignation, etc.).
À vérifier que toutes les transitions clés liées à Axe 5 sont bien tracées (assignation, auto-assignation, début / fin nettoyage).
2.2 – Assignation admin (hotel-admin)
[OK] Page d’assignation

Page hotel/cleaning-assignments qui liste :
chambres en attente (EN_ATTENTE_NETTOYAGE / pending),
chambres assignées (ASSIGNEE / assigned),
agents housekeeping avec leur charge (nb assignées / terminées).
[OK partiel] Modal d’assignation

Déjà présent : numéro chambre, étage, type, dernier client (nom + heure de départ), liste des agents + nb assignées / terminées.
Manques vs spec :
champ/statut “En service / Hors service” pour l’agent (à prévoir dans users ou un champ dérivé).
éventuellement, ajout d’infos sur les auto-assignations pour donner plus de contexte au manager.
[OK] Règle de réassignation

Méthode canReassign + unassignRoom respectent la règle “réassignable uniquement si état ASSIGNEE (pas commencée)”.
2.3 – Vue agent housekeeping (tablette)
[OK partiel] Flux d’actions

L’agent peut :
voir les chambres à nettoyer (pending / assigned / in_progress),
“Prendre en charge” une chambre en attente non assignée (fallback auto_assigned),
“Commencer” (→ in_progress),
“Terminer” (→ done + libération / maintenance).
[Écart] Visibilité des chambres

La spec dit : “L’agent voit uniquement ses chambres assignées” + fallback sur les chambres non assignées.
Aujourd’hui, la liste retourne toutes les chambres à nettoyer de l’hôtel.
À améliorer :
Filtrer par défaut sur ses chambres assignées / en cours,
Ajouter un bloc ou un filtre dédié “Chambres non assignées (fallback)” pour coller au “mode souple” sans noyer l’agent.
[À faire plus tard] Intégration checklist (Axe 1)

Au clic sur “Commencer”, ouvrir la checklist de nettoyage (quand elle sera implémentée) et bloquer la fin tant que la checklist n’est pas complète.
Phase 3 – Axe 1 : Checklist de nettoyage (à implémenter)
[À faire] Schéma BDD

Créer les tables : checklist_templates, room_checklists, checklist_item_results comme décrit dans la spec.
[À faire] Interface admin (hotel-admin)

Écran pour configurer les points par type de chambre (simple / double / suite), obligatoire ou non, ordre, note possible.
[À faire] Intégration côté agent

Sur la vue housekeeping :
quand l’agent clique “Commencer” → création / reprise d’une room_checklist et affichage de la checklist,
bloquer la validation de la chambre si checklist incomplète (back + front).
[À faire] Mode déblocage admin

Permettre au hotel-admin de forcer la validation d’une chambre (avec note obligatoire) dans des cas exceptionnels.
Phase 4 – Axe 3 : Rapport journalier housekeeping (à implémenter)
[À faire] Table & job

Créer daily_reports (hotel_id, report_date, data JSON, etc.).
Job schedulé (daily, heure configurable) qui:
agrège room_assignments, checklists, pannes associées,
calcule les indicateurs définis (chambres nettoyées / en attente / maintenance, auto‑assignées, temps moyen, etc.).
[À faire] UI & export

Page dans le dashboard hotel-admin pour voir :
le résumé du jour,
l’historique des rapports,
un bouton Export PDF (via DomPDF déjà installé).
Option pour envoyer le rapport par email aux destinataires configurés.
Phase 5 – Axe 4 : Dashboard maintenance enrichi (à implémenter)
[À faire] Colonnes supplémentaires pannes

Ajouter technician_id, resolution_notes, duration_minutes.
[À faire] Vues

Liste des pannes actives triées par criticité / ancienneté + actions (prendre en charge, résoudre, marquer hors service).
Onglet “Historique des pannes” sur la fiche chambre.
Page stats mensuelles (pannes par type, par chambre, délais moyens, etc.) + export CSV/PDF.
Phase 6 – UI globale & expérience utilisateur
[OK] Sidebars et boutons principaux

Liens réception, hotel-admin, housekeeping, maintenance déjà ajoutés (à revalider visuellement une fois les problèmes d’accès réglés).
[À améliorer] Cohérence visuelle & libellés

Vérifier pour chaque rôle :
que les menus n’affichent que les modules réellement activés (via SettingsResolver).
que les libellés d’état et d’actions sont alignés sur la spec (ex. EN_ATTENTE_NETTOYAGE, ASSIGNEE, EN_COURS_NETTOYAGE, etc., même si derrière les codes sont pending / assigned / in_progress).
[À faire] Gestion fine des erreurs d’accès

S’assurer que :
les 404 sont bien de “vrais” 404 (route inexistante) et pas des problèmes de config,
les accès refusés (rôle / permissions) renvoient une 403 claire et redirigent correctement vers le bon dashboard.
Phase 7 – Recette complète & stabilisation
[À faire] Scénarios de bout en bout

Écrire et jouer des scénarios complets basés sur la spec :
réservation → validation → check‑in → check‑out → EN_ATTENTE_NETTOYAGE → assignation → nettoyage → dispo / maintenance,
pannes critiques → affichage criticité + escalade,
fallback housekeeping,
rapport journalier généré.
[À faire] Tests multi‑rôles

Tester chaque flux avec les rôles : super-admin, hotel-admin, receptionist, housekeeping, maintenance, laundry.
[À faire] Documentation rapide

Mettre à jour un petit README fonctionnel (ou une doc interne) listant :
les axes implémentés,
les écrans par rôle,
les limitations / choses à venir.
Si tu veux, on peut maintenant prendre Phase 0 + 1 + 2 et les transformer en tickets concrets (ou en checklist plus détaillée) puis les attaquer un par un dans le code.