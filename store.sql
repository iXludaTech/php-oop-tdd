-- =====================================================================
-- iXludaTech Bug Report App - Database Schema & Seed Data
--
-- Import this file via phpMyAdmin or the MySQL CLI to create the
-- application database (`bug_app`) and the test database (`bug_app_testing`)
-- along with a `reports` table and some sample records.
--
-- CLI example:
--   mysql -u root -p < store.sql
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Application database
-- ---------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `bug_app`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bug_app`;

CREATE TABLE IF NOT EXISTS `reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_type` VARCHAR(50) NOT NULL,
  `email` VARCHAR(254) NOT NULL,
  `message` TEXT NOT NULL,
  `link` VARCHAR(500) DEFAULT NULL,
  `status` ENUM('new','open','resolved','closed') NOT NULL DEFAULT 'new',
  `priority` ENUM('low','medium','high','critical') NOT NULL DEFAULT 'low',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_reports_status` (`status`),
  KEY `idx_reports_priority` (`priority`),
  KEY `idx_reports_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `action` VARCHAR(20) NOT NULL,
  `entity_type` VARCHAR(50) NOT NULL DEFAULT 'bug_report',
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `message` VARCHAR(500) NOT NULL,
  `data` JSON DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_activities_created_at` (`created_at`),
  KEY `idx_activities_entity` (`entity_type`, `entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed data ----------------------------------------------------------
INSERT INTO `reports` (`report_type`, `email`, `message`, `link`, `status`, `priority`, `created_at`, `updated_at`) VALUES
('video', 'sarah.johnson@example.com', 'The video player does not load the stream on the Safari browser, the spinner keeps spinning forever.', 'https://example.com/watch/101', 'open', 'high', '2026-07-02 09:14:00', '2026-07-02 09:14:00'),
('audio', 'mike.thompson@example.com', 'Audio is out of sync with the video by roughly 2 seconds after seeking.', 'https://example.com/watch/102', 'open', 'medium', '2026-07-05 14:32:00', '2026-07-06 10:05:00'),
('login', 'ana.rodriguez@example.com', 'Users with special characters in their password cannot log in on the mobile app.', NULL, 'new', 'critical', '2026-07-08 18:47:00', '2026-07-08 18:47:00'),
('ui', 'dev.patel@example.com', 'The settings page overflows horizontally on tablets in portrait mode.', 'https://example.com/settings', 'resolved', 'low', '2026-07-10 11:20:00', '2026-07-14 08:55:00'),
('performance', 'liam.wilson@example.com', 'Dashboard takes over 8 seconds to render when more than 500 records are loaded.', 'https://example.com/dashboard', 'open', 'high', '2026-07-12 16:03:00', '2026-07-12 16:03:00'),
('security', 'emma.brown@example.com', 'Reported a potential XSS vector in the search box on older browser versions.', NULL, 'resolved', 'critical', '2026-07-15 08:12:00', '2026-07-18 13:40:00'),
('payment', 'noah.davis@example.com', 'Payment confirmation email is not sent when a discount coupon is applied.', 'https://example.com/checkout', 'open', 'medium', '2026-07-19 20:26:00', '2026-07-20 09:11:00'),
('other', 'olivia.martinez@example.com', 'Printing the invoice cuts off the last column on A4 paper.', NULL, 'closed', 'low', '2026-07-21 10:58:00', '2026-07-24 15:30:00'),
('video', 'lucas.garcia@example.com', 'Subtitle selection is not persisted between sessions on the Android app.', 'https://example.com/watch/203', 'new', 'low', '2026-07-23 12:44:00', '2026-07-23 12:44:00'),
('security', 'mia.anderson@example.com', 'Two-factor authentication codes are sometimes not accepted on the first try.', NULL, 'open', 'high', '2026-07-25 19:37:00', '2026-07-26 07:20:00'),
('ui', 'ethan.taylor@example.com', 'Dark mode toggle resets after refreshing the page.', 'https://example.com/preferences', 'resolved', 'medium', '2026-07-27 09:05:00', '2026-07-29 14:50:00'),
('performance', 'ava.thomas@example.com', 'Image gallery lazy loading causes a white flash on slow connections.', 'https://example.com/gallery', 'new', 'medium', '2026-07-29 17:22:00', '2026-07-29 17:22:00'),
('audio', 'jack.moore@example.com', 'Background music keeps playing after the app is backgrounded on iOS.', NULL, 'open', 'low', '2026-07-30 21:09:00', '2026-07-31 06:41:00'),
('login', 'sophia.jackson@example.com', 'Social login redirects to the wrong account when switching Google accounts.', NULL, 'closed', 'critical', '2026-07-31 13:15:00', '2026-08-01 10:33:00');

-- ---------------------------------------------------------------------
-- Test database (used by the PHPUnit test suite)
-- ---------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `bug_app_testing`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bug_app_testing`;

CREATE TABLE IF NOT EXISTS `reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_type` VARCHAR(50) NOT NULL,
  `email` VARCHAR(254) NOT NULL,
  `message` TEXT NOT NULL,
  `link` VARCHAR(500) DEFAULT NULL,
  `status` ENUM('new','open','resolved','closed') NOT NULL DEFAULT 'new',
  `priority` ENUM('low','medium','high','critical') NOT NULL DEFAULT 'low',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_reports_status` (`status`),
  KEY `idx_reports_priority` (`priority`),
  KEY `idx_reports_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `action` VARCHAR(20) NOT NULL,
  `entity_type` VARCHAR(50) NOT NULL DEFAULT 'bug_report',
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `message` VARCHAR(500) NOT NULL,
  `data` JSON DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_activities_created_at` (`created_at`),
  KEY `idx_activities_entity` (`entity_type`, `entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
