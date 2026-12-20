-- Dental Chart (SVG/JSON) module schema

CREATE TABLE IF NOT EXISTS `form_oe_dental_chart` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pid` bigint(20) NOT NULL,
  `encounter` bigint(20) NOT NULL DEFAULT 0,
  `user_id` int(11) NOT NULL,
  `activity` tinyint(1) NOT NULL DEFAULT 1,
  `chart_date` date NOT NULL,
  `teeth_json` longtext NOT NULL COMMENT 'Validated JSON map of FDI tooth code to status and notes',
  `general_notes` text,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pid_date` (`pid`, `chart_date`)
) ENGINE=InnoDB COMMENT='Interactive SVG/JSON FDI dental charts';
