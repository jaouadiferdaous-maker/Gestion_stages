-- ============================================================
-- Gestion des Stages — schéma de la base de données (sans données)
-- Les données personnelles de l'export d'origine ont été retirées.
-- Import : créer la base puis importer ce fichier (voir README).
-- ============================================================
CREATE DATABASE IF NOT EXISTS `gestion_stages`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `gestion_stages`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `gestion_stages`
--

-- --------------------------------------------------------

--
-- Table structure for table `affectations`
--

CREATE TABLE `affectations` (
  `id` int(11) NOT NULL,
  `stage_id` int(11) NOT NULL,
  `stagiaire_id` int(11) NOT NULL,
  `ancien_encadrant_id` int(11) DEFAULT NULL,
  `nouvel_encadrant_id` int(11) DEFAULT NULL,
  `affecte_par` int(11) DEFAULT NULL,
  `date_affectation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attestations`
--

CREATE TABLE `attestations` (
  `id` int(11) NOT NULL,
  `numero` varchar(50) NOT NULL,
  `stage_id` int(11) NOT NULL,
  `stagiaire_id` int(11) NOT NULL,
  `date_generation` timestamp NOT NULL DEFAULT current_timestamp(),
  `fichier` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `attestations`
--
DELIMITER $$
CREATE TRIGGER `trg_attestation_only_termine` BEFORE INSERT ON `attestations` FOR EACH ROW BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM stages s
    WHERE s.id = NEW.stage_id
      AND s.statut = 'Termine'
  ) THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Attestation تنجم تتخرّج كان لstage Termine';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `demandes`
--

CREATE TABLE `demandes` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `etablissement` varchar(150) DEFAULT NULL,
  `specialite` varchar(150) DEFAULT NULL,
  `type_stage` enum('Stage_ouvrier','Stage_technicien','PFE','Stage_ete','Autre') DEFAULT 'Autre',
  `date_debut_souhaitee` date DEFAULT NULL,
  `date_fin_souhaitee` date DEFAULT NULL,
  `message` text DEFAULT NULL,
  `statut` enum('En_attente','Acceptée','Refusée') NOT NULL DEFAULT 'En_attente',
  `date_demande` timestamp NOT NULL DEFAULT current_timestamp(),
  `traite_par` int(11) DEFAULT NULL,
  `date_traitement` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `encadrants`
--

CREATE TABLE `encadrants` (
  `id` int(11) NOT NULL,
  `cin` varchar(20) DEFAULT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `division` varchar(120) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `archived` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `evaluations`
--

CREATE TABLE `evaluations` (
  `id` int(11) NOT NULL,
  `stage_id` int(11) NOT NULL,
  `stagiaire_id` int(11) NOT NULL,
  `note_technique` decimal(4,2) DEFAULT NULL,
  `note_comportement` decimal(4,2) DEFAULT NULL,
  `note_rapport` decimal(4,2) DEFAULT NULL,
  `note_globale` decimal(4,2) DEFAULT NULL,
  `commentaire` text DEFAULT NULL,
  `evalue_par` int(11) DEFAULT NULL,
  `date_evaluation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `presences`
--

CREATE TABLE `presences` (
  `id` int(11) NOT NULL,
  `stagiaire_id` int(11) NOT NULL,
  `stage_id` int(11) NOT NULL,
  `date_presence` date NOT NULL,
  `statut` enum('Présent','Absent','Retard','Justifié') NOT NULL DEFAULT 'Présent',
  `remarque` varchar(255) DEFAULT NULL,
  `enregistre_par` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rapports`
--

CREATE TABLE `rapports` (
  `id` int(11) NOT NULL,
  `stage_id` int(11) NOT NULL,
  `stagiaire_id` int(11) NOT NULL,
  `fichier` varchar(255) NOT NULL,
  `date_depot` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



--
-- Triggers `rapports`
--
DELIMITER $$
CREATE TRIGGER `trg_rapport_stagiaire_match` BEFORE INSERT ON `rapports` FOR EACH ROW BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM stages
    WHERE id = NEW.stage_id
      AND stagiaire_id = NEW.stagiaire_id
  ) THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Rapport موش تابع لنفس stagiaire';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `stages`
--

CREATE TABLE `stages` (
  `id` int(11) NOT NULL,
  `stagiaire_id` int(11) NOT NULL,
  `encadrant_id` int(11) DEFAULT NULL,
  `type_stage` enum('Stage d''Initiation','Stage de Perfectionnement','PFE') NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `statut` enum('En_cours','Termine') NOT NULL DEFAULT 'En_cours',
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sujet` varchar(255) DEFAULT NULL,
  `titre` varchar(255) DEFAULT NULL,
  `technologies` varchar(255) DEFAULT NULL,
  `duree` varchar(50) DEFAULT NULL,
  `niveau` varchar(50) DEFAULT NULL,
  `annee` int(11) GENERATED ALWAYS AS (year(`date_debut`)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



--
-- Triggers `stages`
--
DELIMITER $$
CREATE TRIGGER `trg_no_overlap_stage` BEFORE INSERT ON `stages` FOR EACH ROW BEGIN
  IF EXISTS (
    SELECT 1 FROM stages s
    WHERE s.stagiaire_id = NEW.stagiaire_id
      AND s.archived = 0
      AND NEW.date_debut <= s.date_fin
      AND NEW.date_fin >= s.date_debut
  ) THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Stagiaire عندو stage متداخل في نفس الفترة';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_stage_after_archive` AFTER UPDATE ON `stages` FOR EACH ROW BEGIN
  IF NEW.archived = 1 THEN
    UPDATE stagiaires s
    SET s.archived = 1
    WHERE s.id = NEW.stagiaire_id
      AND NOT EXISTS (
        SELECT 1 FROM stages st
        WHERE st.stagiaire_id = s.id
          AND st.archived = 0
      );
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_stage_encadrant_required_update` BEFORE UPDATE ON `stages` FOR EACH ROW BEGIN
  IF NEW.statut = 'En_cours' AND NEW.encadrant_id IS NULL THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Stage En_cours لازم encadrant';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_stage_unarchive` AFTER UPDATE ON `stages` FOR EACH ROW BEGIN
  IF OLD.archived = 1 AND NEW.archived = 0 THEN
    UPDATE stagiaires
    SET archived = 0
    WHERE id = NEW.stagiaire_id;
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `stagiaires`
--

CREATE TABLE `stagiaires` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `cin` varchar(20) DEFAULT NULL,
  `specialite` varchar(100) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `date_naissance` date DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `etablissement` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `archived` tinyint(1) DEFAULT 0,
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `taches`
--

CREATE TABLE `taches` (
  `id` int(11) NOT NULL,
  `titre` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `stagiaire_id` int(11) DEFAULT NULL,
  `stage_id` int(11) DEFAULT NULL,
  `assignee_a` int(11) DEFAULT NULL,
  `priorite` enum('Basse','Normale','Haute') NOT NULL DEFAULT 'Normale',
  `statut` enum('A_faire','En_cours','Terminée') NOT NULL DEFAULT 'A_faire',
  `date_echeance` date DEFAULT NULL,
  `cree_par` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('admin','rh','encadrant','stagiaire') DEFAULT NULL,
  `statut` enum('actif','inactif') NOT NULL DEFAULT 'actif',
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Stand-in structure for view `v_stages_annee`
-- (See below for the actual view)
--
CREATE TABLE `v_stages_annee` (
`id` int(11)
,`stagiaire_id` int(11)
,`statut` enum('En_cours','Termine')
,`annee` int(11)
,`nom` varchar(100)
,`prenom` varchar(100)
);

-- --------------------------------------------------------

--
-- Structure for view `v_stages_annee`
--
DROP TABLE IF EXISTS `v_stages_annee`;

CREATE VIEW `v_stages_annee`  AS SELECT `st`.`id` AS `id`, `st`.`stagiaire_id` AS `stagiaire_id`, `st`.`statut` AS `statut`, `st`.`annee` AS `annee`, `s`.`nom` AS `nom`, `s`.`prenom` AS `prenom` FROM (`stages` `st` join `stagiaires` `s` on(`s`.`id` = `st`.`stagiaire_id`)) WHERE `st`.`archived` = 0 ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `affectations`
--
ALTER TABLE `affectations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `stage_id` (`stage_id`),
  ADD KEY `stagiaire_id` (`stagiaire_id`),
  ADD KEY `ancien_encadrant_id` (`ancien_encadrant_id`),
  ADD KEY `nouvel_encadrant_id` (`nouvel_encadrant_id`),
  ADD KEY `affecte_par` (`affecte_par`);

--
-- Indexes for table `attestations`
--
ALTER TABLE `attestations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero` (`numero`),
  ADD UNIQUE KEY `uq_attestation_stage` (`stage_id`),
  ADD KEY `fk_attestations_stage` (`stage_id`),
  ADD KEY `fk_attestations_stagiaire` (`stagiaire_id`);

--
-- Indexes for table `demandes`
--
ALTER TABLE `demandes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `traite_par` (`traite_par`);

--
-- Indexes for table `encadrants`
--
ALTER TABLE `encadrants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cin` (`cin`),
  ADD UNIQUE KEY `uq_encadrants_email` (`email`),
  ADD KEY `fk_encadrant_user` (`user_id`);

--
-- Indexes for table `evaluations`
--
ALTER TABLE `evaluations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_eval_stage` (`stage_id`),
  ADD KEY `stagiaire_id` (`stagiaire_id`),
  ADD KEY `evalue_par` (`evalue_par`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `presences`
--
ALTER TABLE `presences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_presence` (`stagiaire_id`,`stage_id`,`date_presence`),
  ADD KEY `stage_id` (`stage_id`),
  ADD KEY `enregistre_par` (`enregistre_par`);

--
-- Indexes for table `rapports`
--
ALTER TABLE `rapports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rapport_stage` (`stage_id`),
  ADD KEY `fk_rapports_stage` (`stage_id`),
  ADD KEY `fk_rapports_stagiaire` (`stagiaire_id`);

--
-- Indexes for table `stages`
--
ALTER TABLE `stages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stages_stagiaire` (`stagiaire_id`),
  ADD KEY `idx_stages_encadrant` (`encadrant_id`),
  ADD KEY `idx_stages_statut` (`statut`),
  ADD KEY `idx_stages_annee` (`annee`),
  ADD KEY `idx_stages_archived` (`archived`),
  ADD KEY `idx_stages_stagiaire_archived` (`stagiaire_id`,`archived`),
  ADD KEY `idx_stages_encadrant_archived` (`encadrant_id`,`archived`),
  ADD KEY `idx_stages_annee_archived` (`annee`,`archived`);

--
-- Indexes for table `stagiaires`
--
ALTER TABLE `stagiaires`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_stagiaires_email` (`email`),
  ADD UNIQUE KEY `uq_stagiaires_tel` (`telephone`),
  ADD UNIQUE KEY `cin` (`cin`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `taches`
--
ALTER TABLE `taches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `stagiaire_id` (`stagiaire_id`),
  ADD KEY `stage_id` (`stage_id`),
  ADD KEY `assignee_a` (`assignee_a`),
  ADD KEY `cree_par` (`cree_par`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `affectations`
--
ALTER TABLE `affectations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attestations`
--
ALTER TABLE `attestations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `demandes`
--
ALTER TABLE `demandes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `encadrants`
--
ALTER TABLE `encadrants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `evaluations`
--
ALTER TABLE `evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `presences`
--
ALTER TABLE `presences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rapports`
--
ALTER TABLE `rapports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `stages`
--
ALTER TABLE `stages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `stagiaires`
--
ALTER TABLE `stagiaires`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `taches`
--
ALTER TABLE `taches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `affectations`
--
ALTER TABLE `affectations`
  ADD CONSTRAINT `affectations_ibfk_1` FOREIGN KEY (`stage_id`) REFERENCES `stages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `affectations_ibfk_2` FOREIGN KEY (`stagiaire_id`) REFERENCES `stagiaires` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `affectations_ibfk_3` FOREIGN KEY (`ancien_encadrant_id`) REFERENCES `encadrants` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `affectations_ibfk_4` FOREIGN KEY (`nouvel_encadrant_id`) REFERENCES `encadrants` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `affectations_ibfk_5` FOREIGN KEY (`affecte_par`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `attestations`
--
ALTER TABLE `attestations`
  ADD CONSTRAINT `fk_attestations_stage` FOREIGN KEY (`stage_id`) REFERENCES `stages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_attestations_stagiaire` FOREIGN KEY (`stagiaire_id`) REFERENCES `stagiaires` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `demandes`
--
ALTER TABLE `demandes`
  ADD CONSTRAINT `demandes_ibfk_1` FOREIGN KEY (`traite_par`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `encadrants`
--
ALTER TABLE `encadrants`
  ADD CONSTRAINT `fk_encadrant_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `evaluations`
--
ALTER TABLE `evaluations`
  ADD CONSTRAINT `evaluations_ibfk_1` FOREIGN KEY (`stage_id`) REFERENCES `stages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `evaluations_ibfk_2` FOREIGN KEY (`stagiaire_id`) REFERENCES `stagiaires` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `evaluations_ibfk_3` FOREIGN KEY (`evalue_par`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `presences`
--
ALTER TABLE `presences`
  ADD CONSTRAINT `presences_ibfk_1` FOREIGN KEY (`stagiaire_id`) REFERENCES `stagiaires` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `presences_ibfk_2` FOREIGN KEY (`stage_id`) REFERENCES `stages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `presences_ibfk_3` FOREIGN KEY (`enregistre_par`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `rapports`
--
ALTER TABLE `rapports`
  ADD CONSTRAINT `fk_rapports_stage` FOREIGN KEY (`stage_id`) REFERENCES `stages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rapports_stagiaire` FOREIGN KEY (`stagiaire_id`) REFERENCES `stagiaires` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `stages`
--
ALTER TABLE `stages`
  ADD CONSTRAINT `fk_stages_encadrant` FOREIGN KEY (`encadrant_id`) REFERENCES `encadrants` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stages_stagiaire` FOREIGN KEY (`stagiaire_id`) REFERENCES `stagiaires` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `stagiaires`
--
ALTER TABLE `stagiaires`
  ADD CONSTRAINT `stagiaires_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `taches`
--
ALTER TABLE `taches`
  ADD CONSTRAINT `taches_ibfk_1` FOREIGN KEY (`stagiaire_id`) REFERENCES `stagiaires` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `taches_ibfk_2` FOREIGN KEY (`stage_id`) REFERENCES `stages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `taches_ibfk_3` FOREIGN KEY (`assignee_a`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `taches_ibfk_4` FOREIGN KEY (`cree_par`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Colonnes attendues par le code (migration « Phase 1 » intégrée au schéma)
ALTER TABLE `rapports`
  ADD COLUMN `statut` enum('En_attente','Valide','A_revoir') NOT NULL DEFAULT 'En_attente' AFTER `fichier`,
  ADD COLUMN `commentaire_encadrant` text DEFAULT NULL AFTER `statut`;
ALTER TABLE `demandes`
  ADD COLUMN `stagiaire_id` int(11) DEFAULT NULL AFTER `id`,
  ADD KEY `idx_demandes_stagiaire` (`stagiaire_id`);

-- Table de traçabilité utilisée par admin/creer_compte_stagiaire.php
-- (absente de l'export d'origine)
CREATE TABLE IF NOT EXISTS `users_historique` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `detail` text DEFAULT NULL,
  `fait_par` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_users_historique_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Compte administrateur de démarrage (mot de passe provisoire : admin123)
-- À CHANGER dès la première connexion (must_change_password = 1).
INSERT INTO `users` (`username`, `email`, `password_hash`, `role`, `statut`, `must_change_password`)
VALUES ('admin', NULL, '$2y$10$q7NHbyLGcODUflhJqjbQYe3qCbEDcjeU3qaU2k0iw6R5IuxT4.Dge', 'admin', 'actif', 1);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
