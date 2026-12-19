-- ============================================================================
-- DECISION ROOM — Personal Decision Analysis Platform
-- MySQL 8.0+ / MariaDB 10.4+ Database Initialization Script
-- Engine: InnoDB | Charset: utf8mb4
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `decision_room`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `decision_room`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `ratings`;
DROP TABLE IF EXISTS `criteria`;
DROP TABLE IF EXISTS `options`;
DROP TABLE IF EXISTS `decisions`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- TABLE 1: users
-- Stores registered platform users with securely hashed passwords.
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLE 2: decisions
-- Stores each personal decision owned by a user.
-- ----------------------------------------------------------------------------
CREATE TABLE `decisions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `category` VARCHAR(80) NULL,
    `status` ENUM('draft', 'completed') NOT NULL DEFAULT 'draft',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_decisions_user_status` (`user_id`, `status`),
    KEY `idx_decisions_user_created` (`user_id`, `created_at`),
    KEY `idx_decisions_title` (`title`),
    CONSTRAINT `fk_decisions_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLE 3: options
-- Stores the 2 to 5 alternatives being compared within a decision.
-- ----------------------------------------------------------------------------
CREATE TABLE `options` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `decision_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `description` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_options_decision` (`decision_id`),
    CONSTRAINT `fk_options_decision`
        FOREIGN KEY (`decision_id`) REFERENCES `decisions` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLE 4: criteria
-- Stores the 2 to 8 evaluation criteria and their percentage weights (0-100).
-- ----------------------------------------------------------------------------
CREATE TABLE `criteria` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `decision_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `description` TEXT NULL,
    `weight` DECIMAL(6,2) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_criteria_decision` (`decision_id`),
    CONSTRAINT `chk_criteria_weight` CHECK (`weight` >= 0.00 AND `weight` <= 100.00),
    CONSTRAINT `fk_criteria_decision`
        FOREIGN KEY (`decision_id`) REFERENCES `decisions` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLE 5: ratings
-- Stores numerical ratings (1-10) for each (option, criterion) pair.
-- Application-level transactions also verify that option_id and criterion_id
-- belong to the same decision before inserting or updating.
-- ----------------------------------------------------------------------------
CREATE TABLE `ratings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `option_id` INT UNSIGNED NOT NULL,
    `criterion_id` INT UNSIGNED NOT NULL,
    `score` TINYINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ratings_option_criterion` (`option_id`, `criterion_id`),
    KEY `idx_ratings_option` (`option_id`),
    KEY `idx_ratings_criterion` (`criterion_id`),
    CONSTRAINT `chk_ratings_score` CHECK (`score` >= 1 AND `score` <= 10),
    CONSTRAINT `fk_ratings_option`
        FOREIGN KEY (`option_id`) REFERENCES `options` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_ratings_criterion`
        FOREIGN KEY (`criterion_id`) REFERENCES `criteria` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
