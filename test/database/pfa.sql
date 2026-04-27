-- phpMyAdmin SQL Dump - GymConnect PFA
-- Base de données : `pfa`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- Structure de la table `utilisateur`
-- --------------------------------------------------------
CREATE TABLE `utilisateur` (
  `idUtilisateur` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `motDePasse` varchar(255) NOT NULL,
  `typeUtilisateur` enum('adherent','coach','nutritionniste','admin') NOT NULL DEFAULT 'adherent',
  `statut` enum('actif','suspendu','en_attente') NOT NULL DEFAULT 'actif',
  `photo` varchar(255) DEFAULT NULL,
  `dateInscription` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idUtilisateur`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `admin`
-- --------------------------------------------------------
CREATE TABLE `admin` (
  `idAdmin` int(11) NOT NULL,
  `permissions` set('gerer_utilisateurs','gerer_coachs','gerer_programmes','voir_rapports','tout') NOT NULL DEFAULT 'tout',
  `dernierConnexion` datetime DEFAULT NULL,
  PRIMARY KEY (`idAdmin`),
  CONSTRAINT `fk_admin_utilisateur` FOREIGN KEY (`idAdmin`) REFERENCES `utilisateur` (`idUtilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `coach`
-- --------------------------------------------------------
CREATE TABLE `coach` (
  `idCoach` int(11) NOT NULL,
  `specialite` varchar(100) NOT NULL,
  `experience` int(11) NOT NULL,
  `disponibilite` tinyint(1) DEFAULT 1,
  `bio` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`idCoach`),
  CONSTRAINT `fk_coach_utilisateur` FOREIGN KEY (`idCoach`) REFERENCES `utilisateur` (`idUtilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `demande_coach`
-- (Demandes d'adhérents souhaitant devenir coach)
-- --------------------------------------------------------
CREATE TABLE `demande_coach` (
  `idDemande` int(11) NOT NULL AUTO_INCREMENT,
  `idUtilisateur` int(11) NOT NULL,
  `typeRole` enum('coach','nutritionniste') NOT NULL DEFAULT 'coach',
  `specialite` varchar(100) NOT NULL,
  `experience` int(11) NOT NULL,
  `cvPath` varchar(255) DEFAULT NULL,
  `motivation` text DEFAULT NULL,
  `statut` enum('en_attente','approuve','refuse') NOT NULL DEFAULT 'en_attente',
  `dateEnvoi` datetime NOT NULL DEFAULT current_timestamp(),
  `dateTraitement` datetime DEFAULT NULL,
  `commentaireAdmin` text DEFAULT NULL,
  PRIMARY KEY (`idDemande`),
  KEY `fk_demande_utilisateur` (`idUtilisateur`),
  CONSTRAINT `fk_demande_utilisateur` FOREIGN KEY (`idUtilisateur`) REFERENCES `utilisateur` (`idUtilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `sportif` (adhérent)
-- --------------------------------------------------------
CREATE TABLE `sportif` (
  `idSportif` int(11) NOT NULL,
  `age` int(11) NOT NULL,
  `poids` decimal(5,2) NOT NULL,
  `taille` decimal(5,2) NOT NULL,
  `sexe` enum('homme','femme') NOT NULL DEFAULT 'homme',
  `niveauActivite` enum('débutant','intermédiaire','avancé') NOT NULL DEFAULT 'débutant',
  `objectif` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`idSportif`),
  CONSTRAINT `fk_sportif_utilisateur` FOREIGN KEY (`idSportif`) REFERENCES `utilisateur` (`idUtilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `profilphysique`
-- --------------------------------------------------------
CREATE TABLE `profilphysique` (
  `idProfil` int(11) NOT NULL AUTO_INCREMENT,
  `poids` decimal(5,2) NOT NULL,
  `taille` decimal(5,2) NOT NULL,
  `IMC` decimal(4,2) GENERATED ALWAYS AS (`poids` / (`taille` / 100 * (`taille` / 100))) STORED,
  `niveauForme` enum('faible','moyen','bon','excellent') NOT NULL,
  `idSportif` int(11) NOT NULL,
  PRIMARY KEY (`idProfil`),
  UNIQUE KEY `idSportif` (`idSportif`),
  CONSTRAINT `fk_profil_sportif` FOREIGN KEY (`idSportif`) REFERENCES `sportif` (`idSportif`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `programme`
-- --------------------------------------------------------
CREATE TABLE `programme` (
  `idProgramme` int(11) NOT NULL AUTO_INCREMENT,
  `titre` varchar(100) NOT NULL,
  `duree` int(11) NOT NULL,
  `difficulte` enum('facile','moyen','difficile') NOT NULL,
  `dateCreation` date NOT NULL DEFAULT curdate(),
  `idCoach` int(11) NOT NULL,
  PRIMARY KEY (`idProgramme`),
  KEY `fk_programme_coach` (`idCoach`),
  CONSTRAINT `fk_programme_coach` FOREIGN KEY (`idCoach`) REFERENCES `coach` (`idCoach`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `exercice`
-- --------------------------------------------------------
CREATE TABLE `exercice` (
  `idExercice` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `duree` int(11) NOT NULL,
  `repetitions` int(11) DEFAULT 0,
  `videoUrl` varchar(255) DEFAULT NULL,
  `idProgramme` int(11) NOT NULL,
  PRIMARY KEY (`idExercice`),
  KEY `fk_exercice_programme` (`idProgramme`),
  CONSTRAINT `fk_exercice_programme` FOREIGN KEY (`idProgramme`) REFERENCES `programme` (`idProgramme`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `message`
-- --------------------------------------------------------
CREATE TABLE `message` (
  `idMessage` int(11) NOT NULL AUTO_INCREMENT,
  `contenu` text NOT NULL,
  `dateEnvoi` datetime NOT NULL DEFAULT current_timestamp(),
  `lu` tinyint(1) DEFAULT 0,
  `idExpediteur` int(11) NOT NULL,
  `idDestinataire` int(11) NOT NULL,
  PRIMARY KEY (`idMessage`),
  KEY `fk_message_expediteur` (`idExpediteur`),
  KEY `fk_message_destinataire` (`idDestinataire`),
  CONSTRAINT `fk_message_expediteur` FOREIGN KEY (`idExpediteur`) REFERENCES `utilisateur` (`idUtilisateur`) ON DELETE CASCADE,
  CONSTRAINT `fk_message_destinataire` FOREIGN KEY (`idDestinataire`) REFERENCES `utilisateur` (`idUtilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `recommandation`
-- --------------------------------------------------------
CREATE TABLE `recommandation` (
  `idRecommandation` int(11) NOT NULL AUTO_INCREMENT,
  `score` decimal(4,2) NOT NULL,
  `dateRecommandation` date NOT NULL DEFAULT curdate(),
  `idSportif` int(11) NOT NULL,
  `idProgramme` int(11) DEFAULT NULL,
  PRIMARY KEY (`idRecommandation`),
  KEY `fk_recommandation_sportif` (`idSportif`),
  KEY `fk_recommandation_programme` (`idProgramme`),
  CONSTRAINT `fk_recommandation_sportif` FOREIGN KEY (`idSportif`) REFERENCES `sportif` (`idSportif`) ON DELETE CASCADE,
  CONSTRAINT `fk_recommandation_programme` FOREIGN KEY (`idProgramme`) REFERENCES `programme` (`idProgramme`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `suivi`
-- --------------------------------------------------------
CREATE TABLE `suivi` (
  `idSuivi` int(11) NOT NULL AUTO_INCREMENT,
  `dateSuivi` date NOT NULL DEFAULT curdate(),
  `poidsActuel` decimal(5,2) NOT NULL,
  `performance` varchar(200) DEFAULT NULL,
  `objectifAtteint` tinyint(1) DEFAULT 0,
  `idSportif` int(11) NOT NULL,
  PRIMARY KEY (`idSuivi`),
  KEY `fk_suivi_sportif` (`idSportif`),
  CONSTRAINT `fk_suivi_sportif` FOREIGN KEY (`idSportif`) REFERENCES `sportif` (`idSportif`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Données initiales : Compte Admin par défaut
-- --------------------------------------------------------
INSERT INTO `utilisateur` (`nom`, `prenom`, `email`, `motDePasse`, `typeUtilisateur`, `statut`) 
VALUES ('Admin', 'GymConnect', 'admin@gymconnect.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'actif');
-- Mot de passe par défaut : password

INSERT INTO `admin` (`idAdmin`, `permissions`) 
VALUES (LAST_INSERT_ID(), 'tout');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
