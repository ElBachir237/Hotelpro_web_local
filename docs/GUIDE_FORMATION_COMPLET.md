# 🎓 Guide de Formation Complet : HotelPro
> **De débutant à expert : Maîtrisez votre système de gestion hôtelière.**

Ce document est conçu pour former tous les profils d'utilisateurs sur le logiciel **HotelPro**. Que vous soyez réceptionniste, responsable des étages ou administrateur système, ce guide vous accompagnera pas à pas.

---

## 📑 Sommaire
1. [Introduction à HotelPro](#1-introduction)
2. [Niveau 1 : Débutant (Les Fondamentaux)](#2-niveau-1)
3. [Niveau 2 : Intermédiaire (Utilisation Opérationnelle)](#3-niveau-2)
    - [Réceptionniste](#reception)
    - [Housekeeping (Étages)](#housekeeping)
    - [Buanderie (Laundry)](#laundry)
    - [Service Technique (Maintenance)](#maintenance)
4. [Niveau 3 : Avancé (Administration)](#4-niveau-3)
5. [Niveau 4 : Expert (Système & Intégration)](#5-niveau-4)
6. [Dépannage et Support](#6-depannage)

---

<a name="1-introduction"></a>
## 1. Introduction à HotelPro
HotelPro est une solution logicielle multi-hôtel conçue pour centraliser et automatiser la gestion quotidienne d'un établissement hôtelier. Ses points forts sont :
- **L'isolation des données** : Chaque hôtel gère ses propres clients et chambres.
- **La fluidité des flux** : Une action à la réception (Check-out) prévient automatiquement les étages.
- **L'impression réseau** : Gestion intelligente des imprimantes thermiques et laser.

---

<a name="2-niveau-1"></a>
## 2. Niveau 1 : Débutant (Les Fondamentaux)

### 2.1 Connexion et Interface
- **Accès** : Connectez-vous via l'URL fournie avec vos identifiants uniques.
- **Tableau de bord** : Vue d'ensemble des statistiques du jour (Arrivées, Départs, Taux d'occupation).
- **Navigation** : Utilisez la barre latérale pour accéder aux modules autorisés par votre rôle.

### 2.2 Concepts Clés : Les 3 États d'une Chambre
Dans HotelPro, une chambre n'est pas juste "libre" ou "occupée". Elle possède 3 états indépendants :
1. **Occupation** : Libre, Occupée, ou Libérée (en attente de ménage).
2. **Nettoyage** : Aucun, En attente, En cours, Terminé.
3. **Technique** : Normal, Problème, En maintenance, Hors service.

> **Règle d'or** : Une chambre n'est disponible à la vente que si elle est **Libre**, **Propre** et **Technique Normal**.

---

<a name="3-niveau-2"></a>
## 3. Niveau 2 : Intermédiaire (Utilisation Opérationnelle)

<a name="reception"></a>
### 🔑 Profil : Réceptionniste
Votre mission : Gérer le cycle de vie du client.

1. **Réservations** :
   - Consulter les réservations en attente (`Pending`) issues du QR Code.
   - Valider ou Rejeter les demandes après vérification des disponibilités.
2. **Le Check-in (Arrivée)** :
   - Sélectionner la réservation validée.
   - Assigner une chambre disponible.
   - Enregistrer les informations d'identité (Fiche de police).
   - Faire signer le client numériquement.
3. **Le Check-out (Départ)** :
   - Clôturer le séjour. La chambre passe automatiquement en état "Libérée", ce qui alerte le Housekeeping.
4. **Linge Client** :
   - Enregistrer le dépôt de linge d'un client pour la buanderie.

<a name="housekeeping"></a>
### 🧹 Profil : Housekeeping (Étages)
Votre mission : Assurer la propreté et la disponibilité des chambres.

1. **Liste des tâches** : Consultez votre interface mobile pour voir les chambres à nettoyer (celles libérées par la réception).
2. **Processus** :
   - Cliquez sur "Démarrer" pour passer la chambre en "Nettoyage en cours".
   - Une fois fini, cliquez sur "Terminer".
3. **Alertes** :
   - Signalez tout oubli de linge client en chambre.
   - Signalez tout problème technique immédiatement via le bouton dédié.

<a name="laundry"></a>
### 🧺 Profil : Buanderie (Laundry)
Votre mission : Gérer le stock de linge de l'hôtel et le linge privé des clients.

1. **Linge d'hôtel** : Le système génère automatiquement des bons de collecte dès qu'une chambre est marquée "Propre".
2. **Linge client** : Gérez les demandes venant de la réception ou des étages.
3. **Suivi** : Mettez à jour les statuts : *En attente* ➔ *Lavage en cours* ➔ *Prêt*.

<a name="maintenance"></a>
### 🛠️ Profil : Service Technique
Votre mission : Maintenir l'infrastructure en parfait état.

1. **Maintenance des chambres** : Changez l'état technique d'une chambre (ex: "Hors service" pour une fuite d'eau).
2. **Espaces communs** : Gérez les interventions dans les halls, piscines ou cuisines via le module "Espaces".

---

<a name="4-niveau-3"></a>
## 4. Niveau 3 : Avancé (Administration)

### 🏢 Profil : Hotel Admin
Votre mission : Configurer l'outil pour votre établissement spécifique.

- **Gestion des Chambres** : Créer, modifier ou supprimer des numéros de chambres et types de chambres (Standard, Deluxe, etc.).
- **QR Codes** : Générer le QR Code public à afficher à l'entrée de l'hôtel pour que les clients réservent eux-mêmes.
- **Utilisateurs** : Créer les comptes de votre équipe (Réceptionnistes, Agents d'entretien).

### 👑 Profil : Super Admin
Votre mission : Gestion de l'infrastructure globale.

- **Multi-Hôtel** : Créer de nouveaux hôtels dans le système.
- **Gestion des Données** :
  - **Export** : Sauvegarder les données d'un hôtel en format JSON.
  - **Import** : Restaurer ou migrer des données.
  - **Purge** : Nettoyer les vieux logs pour maintenir la rapidité du système.
- **Design & UI** : Personnaliser l'apparence de l'interface pour chaque hôtel.

---

<a name="5-niveau-4"></a>
## 5. Niveau 4 : Expert (Système & Intégration)

### 5.1 Impression Réseau (ESC/POS)
Expertise requise pour configurer les imprimantes thermiques :
- **Scan Réseau** : Utiliser l'outil de détection automatique d'IP.
- **Tests Réels** : Envoyer des commandes `ESC/POS` brutes pour tester les massicots et l'ouverture des tiroirs-caisses.
- **Logs d'impression** : Diagnostiquer pourquoi un ticket ne sort pas (problème réseau vs problème papier).

### 5.2 API & Intégrations
HotelPro dispose d'une API V1 (Sanctum) permettant :
- De connecter des bornes automatiques.
- De lier le logiciel à un site web externe.
- D'extraire des statistiques pour Excel/VBA.

### 5.3 Maintenance Serveur
- **Cache** : Utiliser `php artisan optimize` après chaque mise à jour.
- **Files d'attente (Queues)** : S'assurer que le worker tourne pour l'envoi des emails et la génération des PDF.

---

<a name="6-depannage"></a>
## 6. Dépannage et Support

| Problème | Solution possible |
| :--- | :--- |
| **Une chambre est propre mais invisible en réception** | Vérifiez si l'état technique n'est pas sur "Hors service". |
| **L'imprimante ne répond pas** | Vérifiez l'IP dans le module Impression et lancez un "Test connexion". |
| **Erreur de chargement PDF** | Vérifiez les permissions du dossier `storage/app/public`. |
| **Mot de passe oublié** | Contactez votre Hotel Admin ou Super Admin. |

---
*Document généré le : 22 Mars 2026*
*Version : 2.0*
