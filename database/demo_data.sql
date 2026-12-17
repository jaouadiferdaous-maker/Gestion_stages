-- ============================================================
-- Gestion des Stages — DONNÉES DE DÉMONSTRATION (fictives)
-- ------------------------------------------------------------
-- À importer APRÈS database/gestion_stages.sql, uniquement pour
-- tester/démontrer l'application. Ne pas utiliser en production.
--
-- Comptes créés (mot de passe commun : demo1234) :
--   encadrant.demo   / demo1234  (rôle encadrant)
--   stagiaire.demo   / demo1234  (rôle stagiaire, stage en cours)
--   stagiaire2.demo  / demo1234  (rôle stagiaire, stage terminé
--                                 + évaluation + attestation)
-- Le compte administrateur reste celui du schéma principal
-- (admin / admin123, changement demandé à la 1re connexion).
--
-- Toutes les personnes, e-mails (@demo.local), CIN et téléphones
-- sont fictifs. IDs fixes dans les 9000 : réimporter ce fichier
-- met à jour les mêmes lignes (ON DUPLICATE KEY UPDATE) au lieu
-- de créer des doublons. Les dates sont relatives à CURDATE()
-- pour que le stage « en cours » le reste quel que soit le jour
-- de l'import.
-- ============================================================

USE `gestion_stages`;
SET NAMES utf8mb4;

-- Hash bcrypt de « demo1234 » (généré par password_hash()).
SET @demo_hash = '$2y$10$U0e6BXCbk95OouvLyUfLvOP1y6aIGy703gKMMXx7V5jUh4ZDIe0u.';

-- ---------- Comptes utilisateurs ----------
INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`, `statut`, `must_change_password`)
VALUES
  (9001, 'encadrant.demo',  'encadrant@demo.local',  @demo_hash, 'encadrant', 'actif', 0),
  (9002, 'stagiaire.demo',  'stagiaire@demo.local',  @demo_hash, 'stagiaire', 'actif', 0),
  (9003, 'stagiaire2.demo', 'stagiaire2@demo.local', @demo_hash, 'stagiaire', 'actif', 0)
ON DUPLICATE KEY UPDATE
  `email` = VALUES(`email`), `password_hash` = VALUES(`password_hash`),
  `role` = VALUES(`role`), `statut` = 'actif', `must_change_password` = 0;

-- ---------- Fiche encadrant ----------
INSERT INTO `encadrants` (`id`, `cin`, `nom`, `prenom`, `email`, `telephone`, `division`, `user_id`, `archived`)
VALUES (9001, 'DEMO0001', 'Demo', 'Encadrant', 'encadrant@demo.local', '00000001', 'Informatique (démo)', 9001, 0)
ON DUPLICATE KEY UPDATE
  `nom` = VALUES(`nom`), `prenom` = VALUES(`prenom`), `email` = VALUES(`email`),
  `telephone` = VALUES(`telephone`), `division` = VALUES(`division`),
  `user_id` = VALUES(`user_id`), `archived` = 0;

-- ---------- Fiches stagiaires ----------
INSERT INTO `stagiaires`
  (`id`, `nom`, `prenom`, `cin`, `specialite`, `email`, `date_naissance`,
   `telephone`, `etablissement`, `archived`, `user_id`)
VALUES
  (9001, 'Demo', 'Stagiaire',  'DEMO0002', 'Développement web', 'stagiaire@demo.local',
   '2004-01-01', '00000002', 'Institut de démonstration', 0, 9002),
  (9002, 'Exemple', 'Stagiaire', 'DEMO0003', 'Développement web', 'stagiaire2@demo.local',
   '2004-02-02', '00000003', 'Institut de démonstration', 0, 9003)
ON DUPLICATE KEY UPDATE
  `nom` = VALUES(`nom`), `prenom` = VALUES(`prenom`), `specialite` = VALUES(`specialite`),
  `email` = VALUES(`email`), `telephone` = VALUES(`telephone`),
  `etablissement` = VALUES(`etablissement`), `archived` = 0, `user_id` = VALUES(`user_id`);

-- ---------- Stages ----------
-- 9001 : en cours (commencé il y a 30 jours, finit dans 60 jours)
-- 9002 : terminé (il y a 120 → 30 jours) : évaluation + attestation
INSERT INTO `stages`
  (`id`, `stagiaire_id`, `encadrant_id`, `type_stage`, `date_debut`, `date_fin`,
   `statut`, `archived`, `sujet`, `titre`, `technologies`, `duree`, `niveau`)
VALUES
  (9001, 9001, 9001, 'PFE', DATE_SUB(CURDATE(), INTERVAL 30 DAY),
   DATE_ADD(CURDATE(), INTERVAL 60 DAY), 'En_cours', 0,
   'Application web de démonstration', 'Projet démo en cours', 'PHP, MySQL', '3 mois', 'Licence'),
  (9002, 9002, 9001, 'Stage de Perfectionnement', DATE_SUB(CURDATE(), INTERVAL 120 DAY),
   DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'Termine', 0,
   'Application web de démonstration', 'Projet démo terminé', 'PHP, MySQL', '3 mois', 'Licence')
ON DUPLICATE KEY UPDATE
  `stagiaire_id` = VALUES(`stagiaire_id`), `encadrant_id` = VALUES(`encadrant_id`),
  `type_stage` = VALUES(`type_stage`), `date_debut` = VALUES(`date_debut`),
  `date_fin` = VALUES(`date_fin`), `statut` = VALUES(`statut`), `archived` = 0,
  `sujet` = VALUES(`sujet`), `titre` = VALUES(`titre`), `technologies` = VALUES(`technologies`);

-- ---------- Demandes ----------
-- 9001 : acceptée (stagiaire démo, à l'origine du stage 9001)
-- 9002 : en attente, pour tester le traitement côté admin/RH
INSERT INTO `demandes`
  (`id`, `stagiaire_id`, `nom`, `prenom`, `email`, `telephone`, `etablissement`,
   `specialite`, `type_stage`, `date_debut_souhaitee`, `date_fin_souhaitee`,
   `message`, `statut`, `date_traitement`)
VALUES
  (9001, 9001, 'Demo', 'Stagiaire', 'stagiaire@demo.local', '00000002',
   'Institut de démonstration', 'Développement web', 'PFE',
   DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 60 DAY),
   'Demande de démonstration (fictive).', 'Acceptée', NOW()),
  (9002, NULL, 'Candidate', 'Demo', 'candidate@demo.local', '00000004',
   'Institut de démonstration', 'Développement web', 'Stage_ete',
   DATE_ADD(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 90 DAY),
   'Demande de démonstration en attente (fictive).', 'En_attente', NULL)
ON DUPLICATE KEY UPDATE
  `stagiaire_id` = VALUES(`stagiaire_id`), `nom` = VALUES(`nom`),
  `prenom` = VALUES(`prenom`), `email` = VALUES(`email`),
  `statut` = VALUES(`statut`), `date_traitement` = VALUES(`date_traitement`);

-- ---------- Affectations (historique) ----------
INSERT INTO `affectations`
  (`id`, `stage_id`, `stagiaire_id`, `ancien_encadrant_id`, `nouvel_encadrant_id`, `affecte_par`)
VALUES
  (9001, 9001, 9001, NULL, 9001, NULL),
  (9002, 9002, 9002, NULL, 9001, NULL)
ON DUPLICATE KEY UPDATE
  `stage_id` = VALUES(`stage_id`), `stagiaire_id` = VALUES(`stagiaire_id`),
  `nouvel_encadrant_id` = VALUES(`nouvel_encadrant_id`);

-- ---------- Tâches (stage en cours) ----------
INSERT INTO `taches`
  (`id`, `titre`, `description`, `stagiaire_id`, `stage_id`, `assignee_a`,
   `priorite`, `statut`, `date_echeance`, `cree_par`)
VALUES
  (9001, 'Tâche démo terminée', 'Exemple de tâche déjà réalisée (fictif).',
   9001, 9001, 9002, 'Normale', 'Terminée', DATE_SUB(CURDATE(), INTERVAL 7 DAY), 9001),
  (9002, 'Tâche démo en cours', 'Exemple de tâche en cours (fictif).',
   9001, 9001, 9002, 'Haute', 'En_cours', DATE_ADD(CURDATE(), INTERVAL 7 DAY), 9001),
  (9003, 'Tâche démo à faire', 'Exemple de tâche à venir (fictif).',
   9001, 9001, 9002, 'Basse', 'A_faire', DATE_ADD(CURDATE(), INTERVAL 14 DAY), 9001)
ON DUPLICATE KEY UPDATE
  `titre` = VALUES(`titre`), `description` = VALUES(`description`),
  `statut` = VALUES(`statut`), `date_echeance` = VALUES(`date_echeance`),
  `assignee_a` = VALUES(`assignee_a`), `cree_par` = VALUES(`cree_par`);

-- ---------- Présences (stage en cours, derniers jours) ----------
INSERT INTO `presences`
  (`id`, `stagiaire_id`, `stage_id`, `date_presence`, `statut`, `remarque`, `enregistre_par`)
VALUES
  (9001, 9001, 9001, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Présent', NULL, 9001),
  (9002, 9001, 9001, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Présent', NULL, 9001),
  (9003, 9001, 9001, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Retard', 'Remarque de démonstration', 9001),
  (9004, 9001, 9001, CURDATE(), 'Présent', NULL, 9001)
ON DUPLICATE KEY UPDATE
  `date_presence` = VALUES(`date_presence`), `statut` = VALUES(`statut`),
  `remarque` = VALUES(`remarque`), `enregistre_par` = VALUES(`enregistre_par`);

-- ---------- Rapports ----------
-- Fichiers fictifs : les lignes existent pour l'affichage des listes,
-- mais aucun fichier réel n'est fourni dans uploads/rapports/.
INSERT INTO `rapports` (`id`, `stage_id`, `stagiaire_id`, `fichier`, `statut`, `commentaire_encadrant`)
VALUES
  (9001, 9001, 9001, 'rapport-demo-en-cours.pdf', 'En_attente', NULL),
  (9002, 9002, 9002, 'rapport-demo-termine.pdf', 'Valide', 'Rapport de démonstration validé.')
ON DUPLICATE KEY UPDATE
  `fichier` = VALUES(`fichier`), `statut` = VALUES(`statut`),
  `commentaire_encadrant` = VALUES(`commentaire_encadrant`);

-- ---------- Évaluation (stage terminé) ----------
INSERT INTO `evaluations`
  (`id`, `stage_id`, `stagiaire_id`, `note_technique`, `note_comportement`,
   `note_rapport`, `note_globale`, `commentaire`, `evalue_par`)
VALUES
  (9001, 9002, 9002, 15.00, 16.00, 14.00, 15.00,
   'Évaluation de démonstration (fictive).', 9001)
ON DUPLICATE KEY UPDATE
  `note_technique` = VALUES(`note_technique`),
  `note_comportement` = VALUES(`note_comportement`),
  `note_rapport` = VALUES(`note_rapport`), `note_globale` = VALUES(`note_globale`),
  `commentaire` = VALUES(`commentaire`), `evalue_par` = VALUES(`evalue_par`);

-- ---------- Attestation (stage terminé uniquement) ----------
INSERT INTO `attestations` (`id`, `numero`, `stage_id`, `stagiaire_id`, `fichier`)
VALUES (9001, 'DEMO-9002', 9002, 9002, NULL)
ON DUPLICATE KEY UPDATE
  `numero` = VALUES(`numero`), `stage_id` = VALUES(`stage_id`),
  `stagiaire_id` = VALUES(`stagiaire_id`);
