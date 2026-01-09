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
 * Changes for implementing notifications service.
 * Ticket system improvement
 * Device autobackup
 * Added network map
 * Material repository
 * Email queues update - added support for IMAP library
 * 
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha28'] = array
(
    "ALTER TABLE `api_accounts` ADD `user_id` INT(11) NULL DEFAULT NULL AFTER `allowed_paths`;",

    "CREATE TABLE `api_account_devices` (
        `id` int(11) NOT NULL,
        `api_account_id` int(11) NOT NULL,
        `token` text COLLATE utf8_czech_ci NOT NULL,
        `enabled` int(2) NOT NULL DEFAULT '1',
        `notification_enabled` int(2) NOT NULL DEFAULT '1',
        `notification_ticket_new` int(2) NOT NULL DEFAULT '1',
        `notification_ticket_edit` int(2) NOT NULL DEFAULT '1',
        `notification_ticket_comment` int(2) NOT NULL DEFAULT '1',
        `notification_ticket_own` int(2) NOT NULL DEFAULT '1',
        `notification_monitoring_online` int(2) NOT NULL DEFAULT '1',
        `notification_monitoring_offline` int(2) NOT NULL DEFAULT '1',
        `last_change` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",

    "ALTER TABLE `api_account_devices`
        ADD PRIMARY KEY (`id`),
        ADD KEY `api_account_id` (`api_account_id`);",
    "ALTER TABLE `api_account_devices`
        MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;",
    "ALTER TABLE `api_account_devices` 
        ADD CONSTRAINT `api_account_devices_ibfk_1` FOREIGN KEY (`api_account_id`) REFERENCES `api_accounts`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT",
        
    "ALTER TABLE `tickets` CHANGE `phone` `phone` VARCHAR(20) NULL DEFAULT NULL, CHANGE `duration` `duration` VARCHAR(10) NULL DEFAULT NULL;",
    
    "ALTER TABLE `device_templates` ADD `autobackup_type` SMALLINT NULL DEFAULT NULL AFTER `default`;",
    "ALTER TABLE `devices` ADD `autobackup_type` SMALLINT NULL DEFAULT NULL AFTER `comment`;",
    "ALTER TABLE `devices` ADD `autobackup_state` SMALLINT NULL DEFAULT NULL AFTER `autobackup_type`;",
    
    "ALTER TABLE `tickets` CHANGE `planned_date` `planned_date_start` DATETIME NULL DEFAULT NULL;",
    "ALTER TABLE `tickets` ADD `planned_date_end` DATETIME NULL DEFAULT NULL AFTER `planned_date_start`;",
    "ALTER TABLE `tickets` ADD `agreed_date` DATETIME NULL DEFAULT NULL AFTER `planned_date_end`;",
    "UPDATE tickets SET planned_date_end = planned_date_start + INTERVAL 1 WEEK;",
    "ALTER TABLE `tickets` DROP `upper_limit_date`;",
    "UPDATE `tickets` SET `agreed_date` = `planned_date_start` WHERE `state` = 6;",
    "ALTER TABLE `tickets` CHANGE `planned_date_start` `planned_date_start` DATE NULL DEFAULT NULL, CHANGE `planned_date_end` `planned_date_end` DATE NULL DEFAULT NULL;",
    
    "ALTER TABLE `tickets` ADD `remote_identifier` VARCHAR(50) NULL DEFAULT NULL AFTER `id`;",
    // Update of ticket system foreign keys
    "ALTER TABLE `tickets` CHANGE `user_id` `user_id` INT(11) NULL COMMENT 'user id who added record';",
    "ALTER TABLE `tickets_changes` CHANGE `user_id` `user_id` INT(11) NULL;",
    "ALTER TABLE `tickets_changes` DROP FOREIGN KEY `tickets_changes_ibfk_2`;",
    "ALTER TABLE `tickets_changes` ADD CONSTRAINT `tickets_changes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_changes_details` DROP FOREIGN KEY `tickets_changes_details_ibfk_1`;",
    "ALTER TABLE `tickets_changes_details` ADD CONSTRAINT `tickets_changes_details_ibfk_1` FOREIGN KEY (`tickets_change_id`) REFERENCES `tickets_changes`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_comments` CHANGE `user_id` `user_id` INT(11) NULL;",
    "ALTER TABLE `tickets_comments` DROP FOREIGN KEY `tickets_comments_ibfk_2`;",
    "ALTER TABLE `tickets_comments` ADD CONSTRAINT `tickets_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_users` CHANGE `user_id` `user_id` INT(11) NULL;",
    "ALTER TABLE `tickets_users` DROP FOREIGN KEY `tickets_users_ibfk_1`;", 
    "ALTER TABLE `tickets_users` ADD CONSTRAINT `tickets_users_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_users` DROP FOREIGN KEY `tickets_users_ibfk_2`;",
    "ALTER TABLE `tickets_users` ADD CONSTRAINT `tickets_users_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
    
    "ALTER TABLE `tickets` ADD `auto_close_date` DATE NULL DEFAULT NULL AFTER `done_date`;",
    
    "ALTER TABLE `tickets` ADD `title` VARCHAR(40) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL AFTER `type`;",
	
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	(DEFAULT, 'Ticket - auto-close report', '', '<p><strong>Zpráva systému FreenetIS.</strong></p>\n<p>Právě došlo k automatickému uzavření <strong>{{total}} </strong>tiketů, které byly ve stavu Čeká se:<br />{{ticket_list}}</p>', NULL, 25, 0, 0);",
	
	"CREATE TABLE `tickets_reminders` (`id` INT NOT NULL AUTO_INCREMENT , `ticket_id` INT NOT NULL , `user_id` INT NOT NULL , `minutes` INT NULL DEFAULT NULL COMMENT 'Notify \"n\" minutes before ticket \"agreed_date\"' , `hours` INT NULL DEFAULT NULL COMMENT 'Notify \"n\" hours before ticket \"agreed_date\"' , `days` INT NULL DEFAULT NULL COMMENT 'Notify \"n\" days before ticket \"agreed_date\"' , `state` TINYINT NOT NULL , `self_created` TINYINT NULL DEFAULT '0', `create_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , `update_date` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `tickets_reminders` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT, ADD FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES (NULL, 'Tiket - připomenutí tiketu', '', '<p><strong>Tento e-mail byl automaticky vygenerován systémem FreenetIS.</strong></p><hr /><br/> <p>Připomínka naplánovaného tiketu <strong>{{title}}</strong> v čase <strong>{{agreed_date}}</strong>. </p><br/><p><u>Detail tiketu:</u></p>\n<p><strong>Jméno:</strong> {{name}}</p>\n<p><strong>Adresa:</strong> {{address}}</p>\n<p><strong>Kontaktní informace:</strong> {{contact}}</p>\n<p><strong>Typ: </strong>{{type}}</p>\n<p><strong>Komentář: </strong>{{comment}}</p>\n<p><strong>Priorita:</strong> {{priority}}</p>\n<p><strong>Stav:</strong> <strong style=\"color:red;\">{{state}}</strong></p>\n<p><strong>Plánováno od:</strong> {{planned_date_start}}</p>\n<p><strong>Plánováno do: </strong>{{planned_date_end}}</p>\n<p><strong>Domluveno na: </strong><strong style=\"color:red;\">{{agreed_date}}</strong></p>\n<p><strong>Doba trvání práce:</strong> {{duration}}</p>\n<p><strong>Odkaz: </strong>{{link}}</p>\n<p> </p>\n<p><strong>Přiřazení technici:</strong> {{techs}}</p><p></p><br/><hr />\n     <p><strong>Tento e-mail byl automaticky vygenerován systémem FreenetIS.</strong></p>', NULL, 26, 0, 0)",
    
    "INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'Network_map_Controller', 'network_map', 'Network map' FROM `axo`;",
    
    "ALTER TABLE `jobs` ADD `ticket_id` INT NULL DEFAULT NULL AFTER `job_report_id`;",
	"ALTER TABLE `jobs` CHANGE `suggest_amount` `suggest_amount` INT(11) NULL DEFAULT NULL COMMENT 'suggest amount by user', CHANGE `km` `km` INT(11) NULL DEFAULT NULL, CHANGE `state` `state` TINYINT(1) NULL DEFAULT NULL;",
	"ALTER TABLE `jobs` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
	"CREATE TABLE `materials` ( `id` INT NOT NULL AUTO_INCREMENT , `name` VARCHAR(255) NOT NULL , `default_units` VARCHAR(10) NOT NULL , `ean` VARCHAR(70) NULL DEFAULT NULL , `serial_number` VARCHAR(255) NULL DEFAULT NULL , `default_unit_price` FLOAT NULL DEFAULT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `materials` ADD `is_default` TINYINT NULL DEFAULT NULL AFTER `default_unit_price`;",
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
	"ALTER TABLE `job_reports` ADD `ticket_id` INT NULL DEFAULT NULL AFTER `user_id`;",
	"ALTER TABLE `job_reports` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `job_reports` CHANGE `approval_template_id` `approval_template_id` INT(11) NULL DEFAULT NULL;",
	"INSERT INTO `axo` SELECT MAX(id)+1, 'Work_reports_Controller', 'material', 'Material' FROM axo;",
	
	"ALTER TABLE `job_reports` ADD `state` TINYINT NULL DEFAULT NULL AFTER `type`;",
	"UPDATE job_reports SET state = 1 WHERE ticket_id IS NOT NULL",
	
	"ALTER TABLE `materials` ADD `part_number` VARCHAR(255) NULL DEFAULT NULL AFTER `serial_number`;",
	"ALTER TABLE `job_report_materials` ADD `part_number` VARCHAR(255) NULL DEFAULT NULL AFTER `serial_number`;",
	
	"ALTER TABLE `email_queues` ADD INDEX(`access_time`);",
	"ALTER TABLE `email_queues` ADD `message_id` TEXT NULL DEFAULT NULL AFTER `id`;",
	"ALTER TABLE `email_queues` ADD `create_date` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `access_time`;",
	"ALTER TABLE `email_queues` ADD `from_name` VARCHAR(255) NULL DEFAULT NULL AFTER `from`;",
	"ALTER TABLE `email_queues` ADD `to_name` VARCHAR(255) NULL DEFAULT NULL AFTER `to`;",
	"ALTER TABLE `email_queues` ADD `prev_email_queue_id` INT NULL DEFAULT NULL COMMENT 'Internal link between messages' AFTER `message_id`;",
	"ALTER TABLE `email_queues` ADD FOREIGN KEY (`prev_email_queue_id`) REFERENCES `email_queues`(`id`) ON DELETE SET NULL ON UPDATE SET NULL;",
	"ALTER TABLE `email_queues` ADD `body_plain_text` TEXT NULL DEFAULT NULL AFTER `body`;",
	"ALTER TABLE `tickets` ADD `email_queue_id` INT NULL DEFAULT NULL AFTER `address_point_id`;",
	"ALTER TABLE `tickets` ADD FOREIGN KEY (`email_queue_id`) REFERENCES `email_queues`(`id`) ON DELETE SET NULL ON UPDATE SET NULL;",
	'ALTER TABLE `files` CHANGE `creator_id` `creator_id` INT(11) NULL DEFAULT NULL;',
	"ALTER TABLE `files` ADD `email_queue_id` INT NULL DEFAULT NULL AFTER `file_category_id`;",
	"ALTER TABLE `files` ADD FOREIGN KEY (`email_queue_id`) REFERENCES `email_queues`(`id`) ON DELETE SET NULL ON UPDATE SET NULL;",
);
