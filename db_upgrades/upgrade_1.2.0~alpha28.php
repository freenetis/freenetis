<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
 *
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 *
 * More info about project can be found:
 * http://www.freenetis.org/
 *
 */

/**
 * Materials
 *
 * @author Jakub Juračka, Michal Kliment
 */
$upgrade_sql['1.2.0~alpha28'] = array
(
	"ALTER TABLE `jobs` ADD `ticket_id` INT NULL DEFAULT NULL AFTER `job_report_id`;",
	"ALTER TABLE `jobs` CHANGE `suggest_amount` `suggest_amount` INT(11) NULL DEFAULT NULL COMMENT 'suggest amount by user', CHANGE `km` `km` INT(11) NULL DEFAULT NULL, CHANGE `state` `state` TINYINT(1) NULL DEFAULT NULL;",
	"ALTER TABLE `jobs` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",

	"CREATE TABLE `materials` ( `id` INT NOT NULL AUTO_INCREMENT , `name` VARCHAR(255) NOT NULL , `default_units` VARCHAR(10) NOT NULL , `ean` VARCHAR(70) NULL DEFAULT NULL , `serial_number` VARCHAR(255) NULL DEFAULT NULL , `default_unit_price` FLOAT NULL DEFAULT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `materials` ADD `is_default` TINYINT NULL DEFAULT NULL AFTER `default_unit_price`;",
	"ALTER TABLE `materials` ADD `part_number` VARCHAR(255) NULL DEFAULT NULL AFTER `serial_number`;",
	
	"CREATE TABLE `job_report_materials` ( `id` INT NOT NULL AUTO_INCREMENT , `comment` TEXT NULL DEFAULT NULL , `quantity` FLOAT NULL DEFAULT NULL , `units` VARCHAR(10) NULL DEFAULT NULL , `ean` VARCHAR(70) NULL DEFAULT NULL , `serial_number` VARCHAR(255) NULL DEFAULT NULL , `create_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `job_report_materials` ADD `material_id` INT NOT NULL AFTER `id`;",
	"ALTER TABLE `job_report_materials` ADD `job_report_id` INT NOT NULL AFTER `material_id`;",
	"ALTER TABLE `job_report_materials` ADD `added_by_id` INT NULL DEFAULT NULL AFTER `job_report_id`;",
	"ALTER TABLE `job_report_materials` ADD `last_edit_by_id` INT NULL DEFAULT NULL AFTER `added_by_id`;",
	"ALTER TABLE `job_report_materials` ADD `unit_price` FLOAT NULL DEFAULT NULL AFTER `serial_number`;",
	"ALTER TABLE `job_report_materials` ADD FOREIGN KEY (`job_report_id`) REFERENCES `job_reports`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE;",
	"ALTER TABLE `job_report_materials` ADD FOREIGN KEY (`material_id`) REFERENCES `materials`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE;",
	"ALTER TABLE `job_report_materials` ADD FOREIGN KEY (`added_by_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
	"ALTER TABLE `job_report_materials` ADD FOREIGN KEY (`last_edit_by_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
	"ALTER TABLE `job_report_materials` ADD `part_number` VARCHAR(255) NULL DEFAULT NULL AFTER `serial_number`;",
	
	"ALTER TABLE `job_reports` ADD `ticket_id` INT NULL DEFAULT NULL AFTER `user_id`;",
	"ALTER TABLE `job_reports` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `job_reports` CHANGE `approval_template_id` `approval_template_id` INT(11) NULL DEFAULT NULL;",
	
	"INSERT INTO `axo` SELECT MAX(id)+1, 'Materials_Controller', 'material', 'Material' FROM axo;",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'Materials_Controller', 'material');",
);
