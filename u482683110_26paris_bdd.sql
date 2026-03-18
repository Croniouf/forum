-- phpMyAdmin SQL Dump
-- version 5.1.2
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost:3306
-- Généré le : mer. 18 mars 2026 à 12:10
-- Version du serveur : 5.7.24
-- Version de PHP : 8.3.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `u482683110_26paris_bdd`
--

-- --------------------------------------------------------

--
-- Structure de la table `question`
--

CREATE TABLE `question` (
  `q_id` int(11) NOT NULL,
  `q_titre` varchar(255) NOT NULL,
  `q_contenu` text NOT NULL,
  `q_date_ajout` datetime NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Déchargement des données de la table `question`
--

INSERT INTO `question` (`q_id`, `q_titre`, `q_contenu`, `q_date_ajout`, `user_id`) VALUES
(1, 'Comment configurer PHP avec MySQL ?', 'Bonjour, je débute en PHP et je voudrais savoir comment configurer correctement une connexion à MySQL avec PDO. Quelles sont les bonnes pratiques ?', '2024-01-15 10:30:00', 2),
(2, 'Problème avec les sessions PHP', 'Je rencontre des problèmes avec la gestion des sessions en PHP. Parfois les variables de session disparaissent. Avez-vous des conseils ?', '2024-01-16 14:20:00', 3),
(3, 'Recommandations pour un framework PHP', 'Quel framework PHP me recommandez-vous pour un projet de taille moyenne ? Je cherche quelque chose de bien documenté et avec une bonne communauté.', '2024-01-17 09:15:00', 4),
(4, 'Sécuriser un formulaire d\'inscription', 'Comment bien sécuriser un formulaire d\'inscription contre les injections SQL et le XSS ?', '2024-01-18 16:45:00', 5),
(5, 'Upload de fichiers en PHP', 'Je dois permettre l\'upload d\'images sur mon site. Quelles sont les précautions à prendre pour éviter les problèmes de sécurité ?', '2024-01-19 11:00:00', 1),
(6, 'Comment gérer sa base de donnée', 'Salut tout le monde !', '2026-03-18 01:56:52', 7);

-- --------------------------------------------------------

--
-- Structure de la table `reponse`
--

CREATE TABLE `reponse` (
  `r_id` int(11) NOT NULL,
  `r_contenu` text NOT NULL,
  `r_date_ajout` datetime NOT NULL,
  `r_fk_question_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Déchargement des données de la table `reponse`
--

INSERT INTO `reponse` (`r_id`, `r_contenu`, `r_date_ajout`, `r_fk_question_id`, `user_id`) VALUES
(1, 'Honnêtement je ne sais pas', '2026-03-18 01:57:05', 6, 7);

-- --------------------------------------------------------

--
-- Structure de la table `user_passwords`
--

CREATE TABLE `user_passwords` (
  `user_id` int(11) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `date_modification` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Déchargement des données de la table `user_passwords`
--

INSERT INTO `user_passwords` (`user_id`, `password_hash`, `date_modification`) VALUES
(1, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2026-03-18 00:43:17'),
(2, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2026-03-18 00:43:17'),
(3, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2026-03-18 00:43:17'),
(4, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2026-03-18 00:43:17'),
(5, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2026-03-18 00:43:17'),
(6, '$2y$10$k.QUI3UJM6jB/S.6b5YX1ujaLTFf3F381Ce12dFkNkvyBOdDJvO9q', '2026-03-18 00:54:29'),
(7, '$2y$10$1tqNQDwqGRwYe/WONGAF0.c8kIFD3ZzRAcaJ/4PXp93.HimCJWhXa', '2026-03-18 00:56:27');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur2`
--

CREATE TABLE `utilisateur2` (
  `user_id` int(11) NOT NULL,
  `login` varchar(50) NOT NULL,
  `date_naissance` date DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `date_inscription` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Déchargement des données de la table `utilisateur2`
--

INSERT INTO `utilisateur2` (`user_id`, `login`, `date_naissance`, `email`, `date_inscription`) VALUES
(1, 'admin', '1990-01-01', 'admin@example.com', '2026-03-18 00:43:17'),
(2, 'jean_dupont', '1985-05-15', 'jean.dupont@email.com', '2026-03-18 00:43:17'),
(3, 'marie_martin', '1992-08-22', 'marie.martin@email.com', '2026-03-18 00:43:17'),
(4, 'pierre_durand', '1988-03-10', 'pierre.durand@email.com', '2026-03-18 00:43:17'),
(5, 'sophie_bernard', '1995-11-30', 'sophie.bernard@email.com', '2026-03-18 00:43:17'),
(6, 'parisxavier@free.fr', '2026-03-18', NULL, '2026-03-18 00:54:29'),
(7, 'Xavier Paris', '2026-03-18', NULL, '2026-03-18 00:56:27');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `question`
--
ALTER TABLE `question`
  ADD PRIMARY KEY (`q_id`),
  ADD KEY `idx_question_user` (`user_id`),
  ADD KEY `idx_question_date` (`q_date_ajout`);

--
-- Index pour la table `reponse`
--
ALTER TABLE `reponse`
  ADD PRIMARY KEY (`r_id`),
  ADD KEY `idx_reponse_question` (`r_fk_question_id`),
  ADD KEY `idx_reponse_user` (`user_id`),
  ADD KEY `idx_reponse_date` (`r_date_ajout`);

--
-- Index pour la table `user_passwords`
--
ALTER TABLE `user_passwords`
  ADD PRIMARY KEY (`user_id`);

--
-- Index pour la table `utilisateur2`
--
ALTER TABLE `utilisateur2`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `login` (`login`),
  ADD KEY `idx_utilisateur_login` (`login`);

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `question`
--
ALTER TABLE `question`
  ADD CONSTRAINT `question_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `utilisateur2` (`user_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `reponse`
--
ALTER TABLE `reponse`
  ADD CONSTRAINT `reponse_ibfk_1` FOREIGN KEY (`r_fk_question_id`) REFERENCES `question` (`q_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reponse_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `utilisateur2` (`user_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `user_passwords`
--
ALTER TABLE `user_passwords`
  ADD CONSTRAINT `user_passwords_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `utilisateur2` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
