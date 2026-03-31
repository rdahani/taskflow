-- ============================================================
--  Migration 005 — Tâches personnelles
--  Chaque utilisateur peut créer des tâches visibles par lui seul
-- ============================================================

CREATE TABLE IF NOT EXISTS `taches_personnelles` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`       INT UNSIGNED NOT NULL,
  `titre`         VARCHAR(255) NOT NULL,
  `description`   TEXT,
  `statut`        ENUM('pas_fait','en_cours','en_attente','termine','annule') NOT NULL DEFAULT 'pas_fait',
  `priorite`      ENUM('basse','normale','haute','urgente') NOT NULL DEFAULT 'normale',
  `date_echeance` DATE DEFAULT NULL,
  `pourcentage`   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tp_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX `idx_tp_user` ON `taches_personnelles`(`user_id`);
