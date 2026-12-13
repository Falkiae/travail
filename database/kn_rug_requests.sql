-- Demandes de nettoyage de tapis transmises à l'application interne (app.keepnew.be).
-- Facultatif : la table est aussi créée automatiquement à la première demande.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS `kn_rug_requests` (
  `id` int NOT NULL AUTO_INCREMENT,
  `contact_message_id` int DEFAULT NULL,
  `payload` mediumtext NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `app_synced_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_synced` (`app_synced_at`),
  KEY `idx_message` (`contact_message_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
