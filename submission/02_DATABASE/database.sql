CREATE DATABASE IF NOT EXISTS `lajurin`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `lajurin`;

SET NAMES utf8mb4;
SET time_zone = '+00:00';

DROP TABLE IF EXISTS `stock_counts`;
DROP TABLE IF EXISTS `stock_movements`;
DROP TABLE IF EXISTS `items`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `remember_token` VARCHAR(100) NULL DEFAULT NULL,
  `role` VARCHAR(24) NOT NULL DEFAULT 'warehouse_staff',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_is_active_index` (`role`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `sku` VARCHAR(64) NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `unit` VARCHAR(32) NOT NULL,
  `minimum_stock` INT UNSIGNED NOT NULL DEFAULT 0,
  `current_stock` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `image_path` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `items_sku_unique` (`sku`),
  KEY `items_category_id_foreign` (`category_id`),
  CONSTRAINT `items_category_id_foreign`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `type` VARCHAR(16) NOT NULL,
  `delta_qty` INT NOT NULL,
  `stock_before` INT UNSIGNED NOT NULL,
  `stock_after` INT UNSIGNED NOT NULL,
  `posted_at` DATETIME(6) NOT NULL,
  `counterparty` VARCHAR(160) NULL DEFAULT NULL,
  `reason` VARCHAR(500) NULL DEFAULT NULL,
  `reference` VARCHAR(120) NULL DEFAULT NULL,
  `request_id` CHAR(36) NOT NULL,
  `reversal_of_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_movements_request_id_unique` (`request_id`),
  UNIQUE KEY `stock_movements_reversal_of_id_unique` (`reversal_of_id`),
  KEY `stock_movements_item_id_posted_at_id_index` (`item_id`, `posted_at`, `id`),
  KEY `stock_movements_posted_at_id_index` (`posted_at`, `id`),
  KEY `stock_movements_user_id_foreign` (`user_id`),
  CONSTRAINT `stock_movements_item_id_foreign`
    FOREIGN KEY (`item_id`) REFERENCES `items` (`id`)
    ON DELETE RESTRICT,
  CONSTRAINT `stock_movements_user_id_foreign`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT,
  CONSTRAINT `stock_movements_reversal_of_id_foreign`
    FOREIGN KEY (`reversal_of_id`) REFERENCES `stock_movements` (`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_counts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `approver_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `snapshot_movement_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `adjustment_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `system_stock` INT UNSIGNED NOT NULL,
  `physical_stock` INT UNSIGNED NOT NULL,
  `reason` VARCHAR(500) NOT NULL,
  `approved_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_counts_adjustment_id_unique` (`adjustment_id`),
  KEY `stock_counts_item_id_foreign` (`item_id`),
  KEY `stock_counts_user_id_foreign` (`user_id`),
  KEY `stock_counts_approver_id_foreign` (`approver_id`),
  KEY `stock_counts_snapshot_movement_id_foreign` (`snapshot_movement_id`),
  CONSTRAINT `stock_counts_item_id_foreign`
    FOREIGN KEY (`item_id`) REFERENCES `items` (`id`)
    ON DELETE RESTRICT,
  CONSTRAINT `stock_counts_user_id_foreign`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT,
  CONSTRAINT `stock_counts_approver_id_foreign`
    FOREIGN KEY (`approver_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT,
  CONSTRAINT `stock_counts_snapshot_movement_id_foreign`
    FOREIGN KEY (`snapshot_movement_id`) REFERENCES `stock_movements` (`id`)
    ON DELETE RESTRICT,
  CONSTRAINT `stock_counts_adjustment_id_foreign`
    FOREIGN KEY (`adjustment_id`) REFERENCES `stock_movements` (`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


START TRANSACTION;

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
  (1, 'Demo Admin', 'admin@lajurin.example', NULL, '$2y$10$Ju/IJCZSPf2qCv3shpSPzuDtnV0IVIQpjyb2Z0/3PdU3PTvsM6rO.', NULL, 'admin', 1, '2026-12-10 08:00:00', '2026-12-10 08:00:00'),
  (2, 'Demo Warehouse Staff', 'warehouse_staff@lajurin.example', NULL, '$2y$10$Ju/IJCZSPf2qCv3shpSPzuDtnV0IVIQpjyb2Z0/3PdU3PTvsM6rO.', NULL, 'warehouse_staff', 1, '2026-12-10 08:00:00', '2026-12-10 08:00:00'),
  (3, 'Demo Manager', 'manager@lajurin.example', NULL, '$2y$10$Ju/IJCZSPf2qCv3shpSPzuDtnV0IVIQpjyb2Z0/3PdU3PTvsM6rO.', NULL, 'manager', 1, '2026-12-10 08:00:00', '2026-12-10 08:00:00');

INSERT INTO `categories` (`id`, `name`, `is_active`, `created_at`, `updated_at`) VALUES
  (1, 'Office supplies', 1, '2026-12-10 08:00:00', '2026-12-10 08:00:00'),
  (2, 'IT accessories', 1, '2026-12-10 08:00:00', '2026-12-10 08:00:00'),
  (3, 'Warehouse supplies', 1, '2026-12-10 08:00:00', '2026-12-10 08:00:00');

INSERT INTO `items` (`id`, `category_id`, `sku`, `name`, `unit`, `minimum_stock`, `current_stock`, `is_active`, `image_path`, `created_at`, `updated_at`) VALUES
  (1, 1, 'ATK-001', 'A4 Paper', 'ream', 5, 2, 1, 'demo/ATK-001', '2026-12-10 08:00:00', '2026-12-10 08:05:00'),
  (2, 1, 'ATK-002', 'Black Ballpoint Pen', 'box', 3, 0, 1, 'demo/ATK-002', '2026-12-10 08:00:00', '2026-12-10 08:06:00'),
  (3, 2, 'IT-001', 'USB-C Cable', 'pcs', 5, 18, 1, 'demo/IT-001', '2026-12-10 08:00:00', '2026-12-10 08:07:00'),
  (4, 2, 'IT-002', 'Wireless Mouse', 'pcs', 4, 11, 1, 'demo/IT-002', '2026-12-10 08:00:00', '2026-12-10 08:08:00'),
  (5, 3, 'WH-001', 'Packing Tape', 'roll', 8, 2, 1, 'demo/WH-001', '2026-12-10 08:00:00', '2026-12-10 08:09:00'),
  (6, 3, 'WH-002', 'Shipping Box', 'pcs', 10, 28, 1, 'demo/WH-002', '2026-12-10 08:00:00', '2026-12-10 08:10:00');

INSERT INTO `stock_movements` (`id`, `item_id`, `user_id`, `type`, `delta_qty`, `stock_before`, `stock_after`, `posted_at`, `counterparty`, `reason`, `reference`, `request_id`, `reversal_of_id`) VALUES
  (1,  1, 1, 'in',   20,  0, 20, '2026-12-10 08:01:00.000000', 'Opening inventory', 'Opening stock', NULL, '11111111-1111-4111-8111-111111111101', NULL),
  (2,  1, 2, 'out', -18, 20,  2, '2026-12-10 08:05:00.000000', 'Operations',        NULL,            NULL, '11111111-1111-4111-8111-111111111102', NULL),
  (3,  2, 1, 'in',   12,  0, 12, '2026-12-10 08:01:30.000000', 'Opening inventory', 'Opening stock', NULL, '11111111-1111-4111-8111-111111111103', NULL),
  (4,  2, 2, 'out', -12, 12,  0, '2026-12-10 08:06:00.000000', 'Operations',        NULL,            NULL, '11111111-1111-4111-8111-111111111104', NULL),
  (5,  3, 1, 'in',   24,  0, 24, '2026-12-10 08:02:00.000000', 'Opening inventory', 'Opening stock', NULL, '11111111-1111-4111-8111-111111111105', NULL),
  (6,  3, 2, 'out',  -6, 24, 18, '2026-12-10 08:07:00.000000', 'Operations',        NULL,            NULL, '11111111-1111-4111-8111-111111111106', NULL),
  (7,  4, 1, 'in',   16,  0, 16, '2026-12-10 08:02:30.000000', 'Opening inventory', 'Opening stock', NULL, '11111111-1111-4111-8111-111111111107', NULL),
  (8,  4, 2, 'out',  -5, 16, 11, '2026-12-10 08:08:00.000000', 'Operations',        NULL,            NULL, '11111111-1111-4111-8111-111111111108', NULL),
  (9,  5, 1, 'in',   32,  0, 32, '2026-12-10 08:03:00.000000', 'Opening inventory', 'Opening stock', NULL, '11111111-1111-4111-8111-111111111109', NULL),
  (10, 5, 2, 'out', -30, 32,  2, '2026-12-10 08:09:00.000000', 'Operations',        NULL,            NULL, '11111111-1111-4111-8111-111111111110', NULL),
  (11, 6, 1, 'in',   40,  0, 40, '2026-12-10 08:03:30.000000', 'Opening inventory', 'Opening stock', NULL, '11111111-1111-4111-8111-111111111111', NULL),
  (12, 6, 2, 'out', -12, 40, 28, '2026-12-10 08:10:00.000000', 'Operations',        NULL,            NULL, '11111111-1111-4111-8111-111111111112', NULL);

COMMIT;
