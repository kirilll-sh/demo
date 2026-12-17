CREATE DATABASE IF NOT EXISTS `monolit_kitchen`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `monolit_kitchen`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `login` VARCHAR(64) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(32) NOT NULL DEFAULT 'admin',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_login` (`login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `leads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` VARCHAR(32) NOT NULL,
  `name` VARCHAR(100) NOT NULL DEFAULT '',
  `phone` VARCHAR(32) NOT NULL,
  `channel` VARCHAR(32) NOT NULL DEFAULT 'Telegram',
  `layout` VARCHAR(32) NOT NULL DEFAULT 'straight',
  `size_summary` VARCHAR(100) NOT NULL DEFAULT '',
  `specs_json` JSON NOT NULL,
  `price_min` INT UNSIGNED NOT NULL DEFAULT 0,
  `price_max` INT UNSIGNED NOT NULL DEFAULT 0,
  `timeline` VARCHAR(40) NOT NULL DEFAULT 'soon',
  `utm_json` JSON DEFAULT NULL,
  `status` ENUM('new', 'in_progress', 'measured', 'contract', 'rejected') NOT NULL DEFAULT 'new',
  `manager_note` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_leads_status_created` (`status`, `created_at`),
  UNIQUE KEY `uq_leads_order_code` (`order_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_group` VARCHAR(32) NOT NULL,
  `setting_key` VARCHAR(64) NOT NULL,
  `label` VARCHAR(160) NOT NULL,
  `value` TEXT NOT NULL,
  `field_type` ENUM('text', 'textarea', 'checkbox') NOT NULL DEFAULT 'text',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_site_settings_key` (`setting_key`),
  KEY `idx_site_settings_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `facts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `value_text` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pricing_base` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `param_key` VARCHAR(64) NOT NULL,
  `label` VARCHAR(160) NOT NULL,
  `value` DECIMAL(12, 4) NOT NULL,
  `unit` VARCHAR(32) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pricing_base_key` (`param_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_options` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` VARCHAR(32) NOT NULL,
  `option_key` VARCHAR(64) NOT NULL,
  `title` VARCHAR(120) NOT NULL,
  `note` VARCHAR(255) NOT NULL DEFAULT '',
  `badge` VARCHAR(40) NOT NULL DEFAULT '',
  `image_path` VARCHAR(255) NOT NULL DEFAULT '',
  `price_type` ENUM('none', 'coeff', 'fixed') NOT NULL DEFAULT 'none',
  `price_value` DECIMAL(12, 4) NOT NULL DEFAULT 0.0000,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_quiz_options_cat_key` (`category`, `option_key`),
  KEY `idx_quiz_options_active` (`category`, `is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `projects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `subtitle` VARCHAR(255) NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `price_display` VARCHAR(64) NOT NULL,
  `days_count` SMALLINT UNSIGNED NOT NULL DEFAULT 21,
  `preset_json` JSON NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
