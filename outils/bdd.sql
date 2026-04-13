-- 1. Création de la base de données
CREATE DATABASE IF NOT EXISTS beber_hotel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE beber_hotel;

-- 2. Création de la table 'users'
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) DEFAULT NULL,
  `prenom` varchar(50) DEFAULT NULL,
  `pseudo` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pseudo` (`pseudo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Création de la table 'reservations'
CREATE TABLE `reservations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `tel` varchar(20) DEFAULT NULL,
  `type_chambre` varchar(50) DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `chambre` int(11) DEFAULT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_user_reservation` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Création de la table 'chat_messages'
CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `expediteur` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `date_envoi` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Création de la table 'logs'
CREATE TABLE `logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `utilisateur` varchar(100) DEFAULT NULL,
  `action` text DEFAULT NULL,
  `date_log` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Création de l'utilisateur et attribution des droits
-- On crée un utilisateur 'beber_hotel_user' avec un mot de passe sécurisé
CREATE USER IF NOT EXISTS 'beber_hotel_user'@'%' IDENTIFIED BY 'azerty';

-- On lui donne tous les droits uniquement sur la base 'beber_hotel'
GRANT ALL PRIVILEGES ON beber_hotel.* TO 'beber_hotel_user'@'%';

-- Application des changements de droits
FLUSH PRIVILEGES;