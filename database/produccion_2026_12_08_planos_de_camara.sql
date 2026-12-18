-- Producción (base mlgrupoc_camara): planos de cámara con secciones.
-- Equivale a la migración 2026_12_08_132638_create_chamber_sections_table.
-- MySQL 5.7. Se puede ejecutar más de una vez sin problema. Haz respaldo antes (phpMyAdmin > SQL).

-- 1) Tamaño del plano en cada cámara
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'chambers' AND COLUMN_NAME = 'plan_columns') = 0,
  'ALTER TABLE `chambers` ADD `plan_columns` tinyint unsigned NOT NULL DEFAULT 10 AFTER `name`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'chambers' AND COLUMN_NAME = 'plan_rows') = 0,
  'ALTER TABLE `chambers` ADD `plan_rows` tinyint unsigned NOT NULL DEFAULT 10 AFTER `plan_columns`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2) Secciones (racks) de cada cámara
CREATE TABLE IF NOT EXISTS `chamber_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `chamber_id` bigint unsigned NOT NULL,
  `name` varchar(40) NOT NULL,
  `grid_column` tinyint unsigned NOT NULL,
  `grid_row` tinyint unsigned NOT NULL,
  `column_span` tinyint unsigned NOT NULL DEFAULT '1',
  `row_span` tinyint unsigned NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chamber_sections_chamber_id_name_unique` (`chamber_id`, `name`),
  CONSTRAINT `chamber_sections_chamber_id_foreign` FOREIGN KEY (`chamber_id`) REFERENCES `chambers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Sección elegida en cada grupo de la entrada
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'entry_items' AND COLUMN_NAME = 'chamber_section_id') = 0,
  'ALTER TABLE `entry_items` ADD `chamber_section_id` bigint unsigned DEFAULT NULL AFTER `product_id`, ADD CONSTRAINT `entry_items_chamber_section_id_foreign` FOREIGN KEY (`chamber_section_id`) REFERENCES `chamber_sections` (`id`) ON DELETE RESTRICT', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4) Sección donde está cada caja
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'boxes' AND COLUMN_NAME = 'chamber_section_id') = 0,
  'ALTER TABLE `boxes` ADD `chamber_section_id` bigint unsigned DEFAULT NULL AFTER `current_chamber_id`, ADD CONSTRAINT `boxes_chamber_section_id_foreign` FOREIGN KEY (`chamber_section_id`) REFERENCES `chamber_sections` (`id`) ON DELETE RESTRICT', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 5) Registrar la migración (solo si todavía no está)
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_08_132638_create_chamber_sections_table',
       (SELECT COALESCE(MAX(b.`batch`), 0) + 1 FROM (SELECT `batch` FROM `migrations`) b)
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_08_132638_create_chamber_sections_table');
