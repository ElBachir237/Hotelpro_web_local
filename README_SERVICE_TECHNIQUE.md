# Guide du Service Technique et Maintenance - HotelPro

Ce document détaille le fonctionnement complet du module **Service Technique / Maintenance** au sein de la solution HotelPro, de la configuration initiale à la résolution finale des pannes.

## 1. Introduction
Le module de maintenance est conçu pour assurer le suivi rigoureux de l'état technique de l'établissement. Il permet de signaler, suivre et résoudre les problèmes techniques aussi bien dans les chambres que dans les espaces communs de l'hôtel.

---

## 2. Configuration Initiale (Le Paramétrage)
Avant de pouvoir signaler des pannes, le technicien ou l'administrateur doit configurer le référentiel technique.

### A. Catégories et Types de Pannes
Le système utilise une hiérarchie à deux niveaux pour classer les incidents :
- **Catégories** : Grands domaines d'intervention (ex: Électricité, Plomberie, Menuiserie, Informatique).
- **Types de Pannes** : Problèmes spécifiques au sein d'une catégorie (ex: Sous la catégorie "Électricité" : Ampoule grillée, Prise défectueuse).

**Opérations CRUD :**
- Accessible via : `Maintenance > Configuration > Types de pannes`.
- Permet d'ajouter, modifier ou supprimer (si non utilisées) les catégories et les types.
- Un ordre d'affichage peut être défini pour prioriser les pannes fréquentes.

### B. Espaces de l'Hôtel (Maintenance Areas)
Outre les chambres, l'hôtel dispose d'espaces communs qui nécessitent une surveillance technique.
- **Catégories d'espaces** : Réception, Restaurant, Piscine, Parking, Spa, Salle de sport, Buanderie, etc.
- **Création** : Pour chaque espace, on définit son nom, sa description et éventuellement une catégorie de panne par défaut.

**Gestion des Espaces :**
- Accessible via : `Maintenance > Espaces`.
- Chaque espace possède un **État Technique** :
    - `Normal` : Tout fonctionne.
    - `Problème signalé` (Issue) : Une panne est détectée.
    - `En maintenance` : Des travaux sont en cours.
    - `Hors service` : L'espace est inutilisable.

---

## 3. Signalisation d'une Panne
Le signalement peut être initié par plusieurs rôles (Maintenance, Réception, Housekeeping).

### A. Où signaler ?
1. **Depuis une Chambre** : Via la fiche chambre ou le menu "Signaler une panne".
2. **Depuis un Espace** : Via la liste des espaces communs.
3. **Signalement Libre** : Menu `Maintenance > Pannes > Signaler une panne`.

### B. Informations requises
Lors du signalement, les informations suivantes sont saisies :
- **Lieu** : Chambre spécifique ou Espace sélectionné.
- **Nature** : Sélection de la catégorie et du type de panne.
- **Description** : Détails précis sur le problème constaté.
- **Criticité** : 
    - `Basse` : Gêne mineure.
    - `Moyenne` : À traiter rapidement.
    - `Critique` : Urgence absolue (ex: Inondation, plus d'électricité).

### C. Impact Automatique
- **État de la chambre** : Si une panne est signalée dans une chambre, son état technique passe automatiquement en "Maintenance".
- **Notifications** : 
    - Le service technique reçoit une notification instantanée.
    - **Cas Critique** : Si une panne critique est signalée dans une chambre **occupée**, la réception est immédiatement alertée pour envisager un **délogement** du client.

---

## 4. Workflow de Maintenance (Cycle de Vie)

Le processus suit trois étapes clés représentées par des statuts :

### Étape 1 : Signalée (STATUS_SIGNALEE)
La panne est enregistrée dans le système. Elle apparaît en rouge dans le tableau de bord du technicien. À ce stade, elle attend d'être prise en charge.

### Étape 2 : En Cours (STATUS_EN_COURS)
Le technicien clique sur **"Prendre en charge"**. 
- Le nom du technicien est associé à la panne.
- L'heure de début d'intervention est enregistrée.
- L'état de la chambre ou de l'espace est confirmé en "Maintenance".

### Étape 3 : Résolue (STATUS_RESOLUE)
Une fois les travaux terminés, le technicien marque la panne comme **"Résolue"**.
- Il saisit une **note de clôture** expliquant la solution apportée.
- Il précise la **durée réelle** de l'intervention (facultatif, calculé automatiquement sinon).
- **Conséquence automatique** : L'état technique du lieu repasse en "Normal". Si c'était une chambre, elle redevient disponible pour la vente (après validation éventuelle du ménage).

---

## 5. Suivi et Historique

### Notes d'intervention
À tout moment (pendant que la panne est "En cours"), le technicien peut ajouter des notes intermédiaires pour documenter l'avancement des travaux ou les pièces commandées.

### Historique complet
Toutes les interventions sont archivées. On peut consulter l'historique par :
- **Lieu** : Quelles pannes a subi la chambre 102 sur l'année ?
- **Catégorie** : Avons-nous beaucoup de problèmes de plomberie ce mois-ci ?
- **Technicien** : Performance et charge de travail de l'équipe.

### Statistiques (Stats)
Le module propose des indicateurs de performance (KPI) :
- Temps moyen de résolution (MTTR).
- Répartition des pannes par criticité.
- Volume de pannes par catégorie.
- Exportation des données en CSV pour analyse externe.

---

## 6. Rôles et Permissions
- **Technicien (Maintenance)** : Accès complet au CRUD des types, espaces, signalement et résolution.
- **Réceptionniste** : Peut signaler des pannes et consulter l'état technique pour informer les clients. Reçoit des alertes pour les délogements nécessaires.
- **Gouvernante (Housekeeping)** : Peut signaler des pannes constatées lors du nettoyage des chambres.

---
*Ce document fait partie de la documentation officielle d'HotelPro.*
