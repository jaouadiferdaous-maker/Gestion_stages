# Gestion des Stages — Portail des stages

Application web de gestion des stages en entreprise, développée en
**PHP / MySQL**. Elle couvre tout le parcours d'un stage : demande,
validation par le service RH, affectation d'un encadrant, tâches,
présences, rapport, évaluation, bilan de fin de stage et attestation.

Interface aux couleurs **bleu marine et orange** (thème inspiré du logo
OneTech), avec un design unique et cohérent sur toutes les pages :
page d'accueil publique, connexion, inscription et espaces
administrateur, encadrant et stagiaire. Animations douces (apparition
des sections, transition entre la page d'accueil et la connexion)
en CSS/JavaScript local — **aucune ressource externe (pas de CDN)**,
l'application fonctionne entièrement hors ligne sous XAMPP.

## Fonctionnalités par rôle

### Administrateur / RH (`admin/`)
- Tableau de bord et statistiques, recherche globale (stagiaires, stages)
- Gestion des stagiaires, encadrants et stages (création, modification,
  archive / restauration)
- Traitement des demandes de stage (accepter / refuser)
- Affectation et réaffectation des encadrants, avec historique
- Consultation des évaluations (lecture seule : l'évaluation est faite
  par l'encadrant)
- **Bilans de fin de stage** générés automatiquement (tâches, taux de
  présence, rapport, évaluation) et imprimables
- Génération et impression des attestations (stages terminés)
- Gestion des comptes utilisateurs et paramètres du compte, y compris
  le **changement de mot de passe**

### Encadrant (`encadrant/`)
- Inscription publique « Je suis encadrant » (compte créé par
  l'encadrant lui-même, connexion immédiate)
- Tableau de bord avec notifications (rapports à valider, tâches en
  retard, évaluations à faire)
- Création et suivi des tâches de ses stagiaires
- Pointage des présences de ses stagiaires
- Validation des rapports avec commentaire
- Évaluation de ses stagiaires

### Stagiaire (`stagiaire/`)
- Inscription publique « Je suis stagiaire »
- Demande de stage et suivi de ses demandes
- Suivi du stage en cours : progression, jours restants, tâches
  assignées et échéances
- Dépôt du rapport (PDF/DOC/DOCX) et retour de l'encadrant
- Consultation de son évaluation, de son bilan et de son attestation

### Comptes et accès
- Connexion unique, redirection selon le rôle
  (`admin`, `rh`, `encadrant`, `stagiaire`)
- Mot de passe oublié par lien de réinitialisation
- Session vérifiée en base à chaque page protégée ; compte suspendu
  bloqué à la connexion

## Technologies

- **PHP 8** (PDO, requêtes préparées, `password_hash()`)
- **MySQL / MariaDB** (clés étrangères, triggers de cohérence)
- **HTML / CSS / JavaScript** vanilla, design responsive
- Protection **CSRF** sur les formulaires, contrôle de rôle sur chaque
  page protégée, envoi de fichiers sécurisé (exécution de scripts
  désactivée dans `uploads/`)

## Installation (XAMPP)

1. Installer [XAMPP](https://www.apachefriends.org/) et démarrer
   **Apache** et **MySQL**.
2. Copier le dossier du projet dans `C:\xampp\htdocs\Gestion_stages`
   (le nom doit correspondre à `BASE_URL` dans `includes/config.php` :
   `/Gestion_stages`).
3. Ouvrir phpMyAdmin (`http://localhost/phpmyadmin`), onglet
   **Importer**, et importer `database/gestion_stages.sql`.
   Ce fichier crée la base `gestion_stages`, les tables et le compte
   administrateur de démarrage — sans aucune donnée personnelle.
4. *(Optionnel, pour tester)* importer ensuite `database/demo_data.sql`
   pour charger des données de démonstration fictives.
5. Ouvrir `http://localhost/Gestion_stages` dans le navigateur.

### Configuration

Par défaut : hôte `127.0.0.1`, port `3306`, base `gestion_stages`,
utilisateur `root` sans mot de passe (XAMPP standard, voir
`includes/connexion.php`). Pour un autre environnement, définir les
variables d'environnement `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`,
`DB_PASS` — ne jamais mettre un vrai mot de passe dans le code publié.

## Comptes de démonstration

| Rôle | Identifiant | Mot de passe |
|---|---|---|
| Administrateur | `admin` | `admin123` *(à changer à la 1re connexion)* |
| Encadrant (démo) | `encadrant.demo` | `demo1234` |
| Stagiaire (démo) | `stagiaire.demo` | `demo1234` |
| Stagiaire (démo) | `stagiaire2.demo` | `demo1234` |

Les comptes démo viennent de `database/demo_data.sql` (personnes,
e-mails `@demo.local`, CIN et téléphones entièrement fictifs).
Ne jamais importer ce fichier en production.

## Captures d'écran

Les captures se placent dans `docs/screenshots/` (page d'accueil,
connexion, tableaux de bord admin / encadrant / stagiaire).
Voir `docs/screenshots/README.md` pour la liste suggérée.

## Structure du projet

```
Gestion_stages/
├── index.php              Page d'accueil publique
├── admin/                 Espace administrateur / RH
├── encadrant/             Espace encadrant
├── stagiaire/             Espace stagiaire
├── includes/              Configuration, connexion BDD, authentification,
│                          inscriptions, mot de passe oublié
├── assets/                CSS, JavaScript et images (thème OneTech)
├── database/
│   ├── gestion_stages.sql Schéma complet + compte admin de démarrage
│   └── demo_data.sql      Données de démonstration fictives (optionnel)
├── uploads/               Rapports déposés (non versionnés)
└── docs/screenshots/      Captures d'écran
```

## Auteure

**Ferdaous Jaouadi** — Licence en Technologies Informatiques,
spécialité Développement des Systèmes d'Information (DSI),
ISET Béja, Tunisie.
