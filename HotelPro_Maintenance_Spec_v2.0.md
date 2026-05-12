# SERVICE TECHNIQUE & MAINTENANCE
**Spécification Fonctionnelle du Module — HotelPro v2.0**

---

## 1. Introduction

Le module Service Technique & Maintenance assure le suivi rigoureux de l'état technique de l'établissement. Il couvre aussi bien les chambres que les espaces communs (zones techniques, zones de service, espaces clients), et permet de signaler, suivre et clôturer des incidents tout en informant automatiquement les services concernés selon la criticité.

**Principes fondateurs du module :**

- Toute panne est tracée avec horodatage, auteur du signalement et technicien intervenant.
- Un technicien se saisit lui-même des pannes — aucune assignation forcée par un responsable.
- L'impact sur les chambres et espaces est automatiquement répercuté sans action manuelle.
- Les alertes sont déclenchées automatiquement selon le contexte (chambre occupée, criticité critique).
- L'historique complet est conservé indéfiniment et consultable par lieu, type, période ou technicien.

---

## 2. Configuration Initiale

La configuration du référentiel technique est réalisée par l'administrateur avant la mise en service du module. Elle structure l'ensemble des données utilisées lors des signalements.

### 2.1 Catégories et Types de Pannes

Le système classe les incidents en deux niveaux hiérarchiques :

- **Catégorie** : grand domaine d'intervention (ex : Électricité, Plomberie, Menuiserie, Climatisation, Informatique, Sécurité).
- **Type de panne** : problème spécifique rattaché à une catégorie (ex : sous « Électricité » → Ampoule grillée, Prise défectueuse, Disjoncteur déclenché).

**Gestion :**

- Accès via : `Maintenance > Configuration > Types de pannes`.
- Opérations disponibles : Créer, Modifier, Supprimer (si non utilisées), Ordonner l'affichage.
- Un ordre d'affichage est configurable pour faire remonter les types les plus fréquents.

---

### 2.2 Espaces Techniques

Un espace est toute zone de l'hôtel hors chambre pouvant faire l'objet d'un signalement technique : zones communes, zones de service, espaces techniques, infrastructures. Chaque espace est une entité autonome avec son propre état, ses pannes et son historique.

**Exemples d'espaces configurables :**

| Espaces clients | Espaces de service | Infrastructures |
|---|---|---|
| Réception, Restaurant, Bar, Lobby, Salle de conférence, Piscine, Spa, Salle de sport, Terrasse, Parking | Cuisine principale, Office, Buanderie, Local technique, Réserve, Vestiaires personnel | Ascenseurs, Couloirs, Escaliers, Groupe électrogène, Chaufferie, Centrale de climatisation, Tableau électrique |

---

#### A. Formulaire de Création d'un Espace

##### Identification

| Champ | Type | Description / Valeurs attendues | Obligatoire |
|---|---|---|---|
| Nom | Texte (100) | Nom affiché de l'espace. Doit être unique dans l'établissement. Ex : Piscine extérieure, Bar Rooftop, Cuisine froide. | **Oui** |
| Code / Référence | Texte (20) | Identifiant court pour recherche et exports. Ex : PISC-01, BAR-02, CUISS-01. Généré automatiquement si vide. | Non |
| Catégorie fonctionnelle | Liste | Restauration \| Loisirs & Bien-être \| Technique \| Commun \| Sécurité \| Administratif \| Infrastructure. | **Oui** |

##### Localisation

| Champ | Type | Description / Valeurs attendues | Obligatoire |
|---|---|---|---|
| Étage / Niveau | Texte (30) | Position dans le bâtiment. Ex : RDC, Niveau 1, Sous-sol, Terrasse. | **Oui** |
| Bâtiment / Aile | Texte (50) | Pour établissements multi-bâtiments. Ex : Aile Est, Bâtiment B, Annexe Piscine. | Non |
| Zone / Secteur | Texte (50) | Subdivision interne si nécessaire. Ex : Côté jardin, Zone fumeurs, Partie froide. | Non |

##### Informations complémentaires

| Champ | Type | Description / Valeurs attendues | Obligatoire |
|---|---|---|---|
| Description | Texte libre | Détails utiles : superficie, équipements présents, accès, contraintes particulières. | Non |
| Catégorie panne par défaut | Liste | Pré-sélectionne la catégorie lors d'un signalement depuis cet espace. Ex : Électricité pour le tableau général. | Non |
| Technicien référent | Liste | Technicien informatif pour cet espace (n'implique aucune assignation automatique). | Non |
| Photo / Plan | Fichier | Photo ou plan de l'espace pour faciliter l'identification. Formats : jpg, png, pdf. Max 5 Mo. | Non |

##### Paramètres système

| Champ | Type | Description / Valeurs attendues | Obligatoire |
|---|---|---|---|
| Actif | Booléen | Si désactivé : l'espace n'apparaît plus dans les formulaires de signalement. Historique conservé. | **Oui** |
| Ordre d'affichage | Entier | Définit la position dans les listes déroulantes de signalement. Défaut : ordre de création. | Non |

---

#### B. Opérations CRUD sur les Espaces

Accessible via : `Maintenance > Configuration > Espaces`.

- **Créer** : formulaire avec les champs ci-dessus. Un espace peut être créé à tout moment, même en cours d'exploitation.
- **Modifier** : tous les champs sont éditables. Si des pannes sont déjà rattachées à l'espace, le Code/Référence devient en lecture seule.
- **Désactiver** : masque l'espace des listes de signalement sans toucher à l'historique. Réactivable à tout moment.
- **Supprimer** : uniquement autorisé si aucune panne n'a jamais été enregistrée sur cet espace.
- **Consulter la fiche** : affiche l'état technique actuel, les pannes ouvertes, et l'historique complet avec filtres.

---

#### C. État Technique d'un Espace

L'état est calculé automatiquement par le système selon les pannes rattachées. Il ne se modifie pas manuellement, sauf le cas « Hors service » qui peut être forcé par l'administrateur.

| Statut | Couleur | Description |
|---|---|---|
| 🟢 Normal | Vert | Aucune panne ouverte sur cet espace. |
| 🟠 Problème signalé | Orange | Au moins une panne enregistrée, non encore prise en charge. |
| 🔵 En maintenance | Bleu | Au moins une intervention en cours par un technicien. |
| 🔴 Hors service | Rouge foncé | Espace déclaré inutilisable. Peut être forcé manuellement par l'admin. |

> **Règle de priorité des états :** si un espace cumule plusieurs pannes de statuts différents, l'état affiché est le plus sévère : `Hors service > En maintenance > Problème signalé > Normal`. L'état revient automatiquement à Normal dès que toutes les pannes ouvertes sont clôturées.

---

## 3. Signalement d'une Panne

### 3.1 Points d'entrée

Un signalement peut être initié depuis trois points selon le contexte de l'utilisateur :

- **Fiche chambre** : bouton « Signaler une panne » directement depuis la fiche de la chambre concernée.
- **Fiche espace** : même bouton disponible sur la fiche de chaque espace commun.
- **Signalement libre** : `Maintenance > Pannes > Nouvelle panne` — permet de choisir librement le lieu (chambre ou espace).

### 3.2 Formulaire de Signalement

| Champ | Description | Obligatoire |
|---|---|---|
| Lieu | Chambre sélectionnée ou Espace commun. Pré-rempli si ouvert depuis une fiche. | **Oui** |
| Catégorie | Domaine technique concerné. Pré-rempli selon la catégorie par défaut de l'espace si définie. | **Oui** |
| Type de panne | Problème spécifique parmi les types configurés dans la catégorie choisie. | **Oui** |
| Description | Détails libres sur le problème constaté. Minimum 10 caractères recommandé. | **Oui** |
| Criticité | Basse / Moyenne / Critique (voir §3.3). | **Oui** |
| Photos | Illustrations de la panne. Formats jpg/png, jusqu'à 5 photos, max 5 Mo chacune. | Non |

### 3.3 Niveaux de Criticité

| Niveau | Couleur | Description |
|---|---|---|
| ⚪ Basse | Gris | Gêne mineure. À traiter selon disponibilité, pas d'urgence. |
| 🟠 Moyenne | Orange | Problème notable à résoudre rapidement (dans la journée). |
| 🔴 Critique | Rouge vif | Urgence absolue : inondation, coupure électrique, danger pour les clients. |

### 3.4 Effets Automatiques au Signalement

- **État technique du lieu** : passe immédiatement en « Problème signalé ».
- **Notification techniciens** : alerte envoyée à tous les techniciens disponibles dans le tableau de bord.
- **Panne Critique + chambre occupée** : alerte spécifique envoyée à la réception pour évaluation d'un délogement. La décision reste humaine.
- **Pannes multiples sur un même lieu** : chaque panne est indépendante. Elles s'accumulent sans se bloquer mutuellement.

---

## 4. Cycle de Vie d'une Panne

### 4.1 Vue d'ensemble

Toute panne suit un cycle linéaire à trois étapes. Chaque transition est horodatée et définitive (pas de retour arrière possible).

| Étape | Déclencheur | Résultat |
|---|---|---|
| **1. Signalée** | Soumission du formulaire. | Panne visible dans le tableau de bord. Notification envoyée. |
| **2. En cours** | Technicien clique sur « Prendre en charge ». | Technicien associé, heure de début enregistrée, état du lieu → En maintenance. |
| **3. Résolue** | Technicien clique sur « Marquer comme résolue ». | Note de clôture saisie, durée calculée, état du lieu → Normal. |

### 4.2 Étape 1 — Signalée

- La panne est enregistrée avec toutes les informations saisies.
- Elle apparaît colorée selon la criticité : rouge (Critique), orange (Moyenne), gris (Basse).
- Elle est visible par tous les techniciens — n'importe lequel peut la prendre en charge.
- Aucun délai de prise en charge forcé dans cette version.

### 4.3 Étape 2 — En Cours

- Le technicien clique sur « Prendre en charge » depuis le tableau de bord ou la fiche panne.
- Son identifiant est enregistré sur la panne. Une seule prise en charge par panne est possible.
- L'heure de début d'intervention est enregistrée automatiquement.
- L'état technique du lieu passe en « En maintenance ».
- Le technicien peut ajouter des notes d'avancement à tout moment (pièces commandées, blocages, observations).

### 4.4 Étape 3 — Résolue

- Le technicien clique sur « Marquer comme résolue » depuis la fiche panne.
- Il saisit une **note de clôture obligatoire** décrivant la solution apportée.
- Il peut ajouter des photos de clôture (état après intervention).
- La durée d'intervention est calculée automatiquement. Elle peut être corrigée manuellement.

**Effets automatiques à la clôture :**

- L'état technique du lieu repasse en « Normal ».
- Si c'était une chambre, elle redevient techniquement disponible (sous réserve de validation ménage si applicable).
- Si d'autres pannes sont encore ouvertes sur le même lieu, l'état reste « En maintenance » jusqu'à clôture totale.

---

## 5. Suivi, Notes et Historique

### 5.1 Notes d'Intervention

Pendant toute la durée d'une panne (du signalement à la clôture), n'importe quel technicien peut ajouter des notes intermédiaires horodatées.

- Exemples : pièce commandée, attente fournisseur, intervention partielle, point bloquant, résultat diagnostic.
- Visibles par tous les techniciens et l'administrateur.
- Non supprimables après création (traçabilité intégrale).

### 5.2 Historique

Toutes les interventions sont archivées de manière permanente, accessibles par filtres :

- **Par lieu** : toutes les pannes d'une chambre ou d'un espace sur une période donnée.
- **Par catégorie** : volume d'incidents plomberie, électricité, etc.
- **Par criticité** : isoler uniquement les pannes critiques.
- **Par technicien** : charge de travail et historique individuel.
- **Par période** : date de début / fin ajustable librement.

### 5.3 Statistiques et KPIs

- Temps moyen de résolution (MTTR) global et par catégorie.
- Répartition des pannes par criticité.
- Volume de pannes par catégorie et par mois.
- Lieux les plus touchés (classement chambres/espaces par nombre d'incidents).
- Taux de résolution dans la journée.
- Export CSV pour analyse externe (Excel, tableur, BI).

---

## 6. Rôles et Permissions

| Rôle | Signaler | Prendre en charge | Résoudre | Consulter |
|---|:---:|:---:|:---:|:---:|
| Technicien | ✅ | ✅ | ✅ | ✅ |
| Administrateur | ✅ | ✅ | ✅ | ✅ |
| Réceptionniste | ✅ | ❌ | ❌ | ✅ |
| Gouvernante (Housekeeping) | ✅ | ❌ | ❌ | ✅ |

**Précisions :**

- **Administrateur** : gère également le référentiel complet (catégories, types, espaces). Peut forcer l'état « Hors service » d'un espace.
- **Technicien** : seul rôle pouvant prendre en charge et clôturer une panne.
- **Réceptionniste** : reçoit les alertes de délogement pour pannes critiques en chambre occupée.
- **Gouvernante** : peut signaler des pannes constatées lors du nettoyage. Consultation uniquement ensuite.

---

## 7. Règles Métier Clés

| Règle | Comportement attendu |
|---|---|
| Panne critique + chambre occupée | Alerte automatique à la réception pour évaluation délogement. Décision humaine. |
| Pannes multiples sur un même lieu | Indépendantes. Le lieu reste en maintenance tant qu'une panne ouverte existe. |
| Prise en charge | Auto-assignation uniquement. Un technicien prend lui-même en charge. Une seule prise en charge par panne. |
| Note de clôture | Obligatoire. Impossible de résoudre une panne sans saisir la note de clôture. |
| Suppression d'une panne | Interdite après création. Une panne se clôture, elle ne se supprime pas. |
| Retour arrière de statut | Interdit. Le cycle `Signalée → En cours → Résolue` est strictement unidirectionnel. |
| Chambre en maintenance | Non proposable à la vente si au moins une panne ouverte existe sur la chambre. |
| Espace hors service (forcé) | Seul l'administrateur peut forcer l'état Hors service indépendamment des pannes. |
| Suppression d'un espace | Uniquement si aucune panne n'a jamais été enregistrée sur cet espace. |
| Désactivation d'un espace | L'espace disparaît des listes de signalement. Son historique et ses pannes en cours restent accessibles. |

---

## 8. Hors Périmètre (Version 2.0)

Fonctionnalités explicitement exclues de cette version, adressables dans une version future :

- Gestion du stock de pièces et consommables de maintenance.
- SLA automatiques avec relance si non-prise en charge après un délai défini.
- Assignation forcée d'une panne à un technicien par un responsable.
- Intégration avec système de ticketing externe (JIRA, Freshdesk, etc.).
- Notifications SMS ou WhatsApp.
- Maintenance préventive planifiée (calendrier d'entretien récurrent).
- Communication avec d'autres modules métier (Restauration, Économat) via API inter-applications.

---

*Document interne HotelPro — Spécification Fonctionnelle v2.0*
