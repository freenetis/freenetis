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
 * Customer service
 *
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha47'] = array
(
	'INSERT INTO axo SELECT MAX(id)+1, "Customer_settings_Controller", "customer_settings", "Customer Settings" FROM axo;',
	'INSERT INTO axo SELECT MAX(id)+1, "Customer_settings_Controller", "documents", "Documents" FROM axo;',
	'INSERT INTO axo SELECT MAX(id)+1, "Customer_settings_Controller", "fees", "Fees" FROM axo;',
	'INSERT INTO axo SELECT MAX(id)+1, "Customer_settings_Controller", "requests", "Requests" FROM axo;',
	'INSERT INTO axo SELECT MAX(id)+1, "Customer_settings_Controller", "customers", "Customers" FROM axo;',

	// Drop old customer tables
	'DROP TABLE IF EXISTS `customers`;',
	'DROP TABLE IF EXISTS `customers_comments`;',
	
	// Make new customers table
	"CREATE TABLE `customers` ( `id` INT NOT NULL AUTO_INCREMENT , `member_id` INT NOT NULL , `name` VARCHAR(155) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL, `username` VARCHAR(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL , `password` VARCHAR(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL , `temp_password` VARCHAR(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `customers` ADD UNIQUE (`member_id`);",
	"ALTER TABLE `customers` ADD FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `customers` ADD `email` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL AFTER `name`, ADD `phone` VARCHAR(20) NULL DEFAULT NULL AFTER `email`;",
	"ALTER TABLE `customers` ADD `validated` TINYINT NOT NULL DEFAULT '0' AFTER `enabled`;",

	// Edit email_queue table
	"ALTER TABLE `email_queues` ADD `customer_id` INT NULL DEFAULT NULL AFTER `hash`;",
	"ALTER TABLE `email_queues` ADD FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
	
	// Login logs
	"CREATE TABLE `customer_login_logs` ( `id` INT NOT NULL AUTO_INCREMENT , `customer_id` INT NOT NULL , `datetime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , `ip_address` VARCHAR(100) NULL DEFAULT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `customer_login_logs` ADD FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;",

	// New messages
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES (NULL, 'Zákaznická sekce - nové uživatelské heslo', NULL, NULL, NULL, '33', '1', '0')",
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES (NULL, 'Zákaznická sekce - ověřovací SMS', NULL, NULL, NULL, '34', '1', '0')",

	// Add file category for Documents
	"ALTER TABLE `files` ADD `description` TEXT NULL DEFAULT NULL AFTER `name`;",
	"ALTER TABLE `file_categories` CHANGE `created` `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;",
	"INSERT INTO `file_categories` (`id`, `name`, `type`, `file_category_id`, `created`, `creator_id`, `edited`) VALUES (NULL, 'customer documents', '5', NULL, '', NULL, NULL)",

	// Add customer requests table
	"CREATE TABLE `customer_requests` ( `id` INT NOT NULL AUTO_INCREMENT , `customer_id` INT NOT NULL , `enum_type_id` INT NULL DEFAULT NULL , `text` TEXT NOT NULL , `state` INT NULL DEFAULT NULL , `create_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `customer_requests` CHANGE `text` `text` TEXT CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL;",
	"ALTER TABLE `customer_requests` ADD FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `customer_requests` ADD FOREIGN KEY (`enum_type_id`) REFERENCES `enum_types`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"INSERT INTO `enum_type_names` (`id`, `type_name`) VALUES ('17', 'Customer request');",

	"CREATE TABLE `customer_request_comments` ( `id` INT NOT NULL AUTO_INCREMENT , `customer_request_id` INT NOT NULL , `user_id` INT NULL DEFAULT NULL , `text` TEXT NOT NULL , `create_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `customer_request_comments` ADD FOREIGN KEY (`customer_request_id`) REFERENCES `customer_requests`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT; ALTER TABLE `customer_request_comments` ADD FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `customer_request_comments` CHANGE `text` `text` TEXT CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL;",

	// Add customer services table
	"CREATE TABLE `customer_services` ( `id` INT NOT NULL AUTO_INCREMENT , `name` VARCHAR(255) NOT NULL , `description` TEXT NULL DEFAULT NULL , `active_since` DATE NULL DEFAULT NULL , `active_until` DATE NULL DEFAULT NULL , `minimum_duration` INT NULL DEFAULT NULL , `maximum_duration` INT NULL DEFAULT NULL , `amount` FLOAT NOT NULL , `benefit_duration` INT NULL DEFAULT NULL, `benefit_amount` INT NULL DEFAULT NULL, `invoicing_start` INT NOT NULL , `create_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"CREATE TABLE `customer_service_fees` (`id` INT NOT NULL AUTO_INCREMENT , `customer_service_id` INT NOT NULL , `fee_id` INT NOT NULL , `type` SMALLINT NOT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `customer_service_fees` ADD FOREIGN KEY (`customer_service_id`) REFERENCES `customer_services`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT; ALTER TABLE `customer_service_fees` ADD FOREIGN KEY (`fee_id`) REFERENCES `fees`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `customer_services` CHANGE `name` `name` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL, CHANGE `description` `description` TEXT CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL;",
	"ALTER TABLE `customer_services` ADD `free_storno` TINYINT NULL DEFAULT NULL AFTER `maximum_duration`;",
	"ALTER TABLE `customer_services` ADD `default_order_id` INT NULL DEFAULT NULL AFTER `benefit_amount`;",
	"ALTER TABLE `customer_services` ADD FOREIGN KEY (`default_order_id`) REFERENCES `orders`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `customer_services` ADD `default_invoicing_type` INT NULL DEFAULT NULL AFTER `default_order_id`;",

	// Customer authentication table
	"CREATE TABLE `customer_authentications` ( `id` INT NOT NULL AUTO_INCREMENT , `customer_id` INT NOT NULL , `phone` VARCHAR(20) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL , `token` VARCHAR(50) CHARACTER SET utf8 COLLATE utf8_bin NULL DEFAULT NULL , `state` TINYINT NOT NULL , `code` VARCHAR(6) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL , `edit_date` DATETIME on update CURRENT_TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP , `create_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `customer_authentications` ADD FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `customer_authentications` ADD `sms_message_id` INT NULL DEFAULT NULL AFTER `customer_id`;",
	"ALTER TABLE `customer_authentications` ADD FOREIGN KEY (`sms_message_id`) REFERENCES `sms_messages`(`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;",

	// Member fees
	"ALTER TABLE `members_fees` ADD `customer_service_id` INT NULL DEFAULT NULL AFTER `fee_id`;",
	"ALTER TABLE `members_fees` ADD FOREIGN KEY (`customer_service_id`) REFERENCES `customer_services`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `members_fees` ADD `benefit_amount` FLOAT NULL DEFAULT NULL AFTER `amount`, ADD `benefit_date_end` DATE NULL DEFAULT NULL AFTER `benefit_amount`;",
	""
	

	// "INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'Amendment_Controller', 'amendment');",
	// "CREATE TABLE `amendments` ( `id` INT NOT NULL AUTO_INCREMENT , `name` VARCHAR(255) NOT NULL , `datetime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , `expiration` DATETIME NULL DEFAULT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	// "ALTER TABLE `amendments` ADD `user_id` INT NOT NULL AFTER `name`;",
	// "INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) VALUES ('281', 'Amendment_Controller', 'amendment', 'Amendment')", // Nastavit na MAX
	// "ALTER TABLE `amendments` ADD `comment` TEXT NULL DEFAULT NULL AFTER `name`, ADD `start_date` DATE NOT NULL AFTER `comment`, ADD `end_date` DATE NULL DEFAULT NULL AFTER `start_date`, ADD `email_subject` VARCHAR(255) NOT NULL AFTER `end_date`, ADD `email_text` TEXT NOT NULL AFTER `email_subject`, ADD `web_text` TEXT NOT NULL AFTER `email_text`;",
	// "ALTER TABLE `amendments` DROP `expiration`;",
	// "ALTER TABLE `amendments` ADD `invoicing_type` TINYINT NOT NULL AFTER `name`;",
	// "ALTER TABLE `amendments` ADD `duration` INT NULL DEFAULT NULL AFTER `invoicing_type`;",
	// "ALTER TABLE `amendments` ADD `contract_id` INT NULL DEFAULT NULL AFTER `id`;",
	// "ALTER TABLE `amendments` ADD `auto_switch_to_indefinite` SMALLINT NULL DEFAULT '0' AFTER `duration`;",

	// // Amendment <-> fee 1:1 relation = for single amendment
	// "ALTER TABLE `amendments` ADD FOREIGN KEY (`contract_id`) REFERENCES `contracts`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	
	// // Amendment <-> fee relation
	// "CREATE TABLE `amendment_groups_fees` ( `amendment_id` INT NOT NULL , `fee_id` INT NOT NULL ) ENGINE = InnoDB;",
	// "ALTER TABLE `amendment_groups_fees` ADD FOREIGN KEY (`amendment_id`) REFERENCES `amendments`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT; ALTER TABLE `amendments_fees` ADD FOREIGN KEY (`fee_id`) REFERENCES `fees`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	// "CREATE TABLE `amendment_groups_members` ( `amendment_id` INT NOT NULL , `member_id` INT NOT NULL ) ENGINE = InnoDB;",
	// "ALTER TABLE `amendment_groups_members` ADD FOREIGN KEY (`amendment_group_id`) REFERENCES `amendment_groups`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT; ALTER TABLE `amendment_groups_members` ADD FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	// "ALTER TABLE `amendment_groups` ADD FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	// "ALTER TABLE `freenetis`.`amendment_groups_members` ADD UNIQUE (`remote_access_hash`);",
	


); // end of $upgrade_sql['1.2.0~alpha47']
