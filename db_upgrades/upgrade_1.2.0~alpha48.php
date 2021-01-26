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
$upgrade_sql['1.2.0~alpha48'] = array
(
	'INSERT INTO axo SELECT MAX(id)+1, "Customer_settings_Controller", "customer_settings", "Customer Settings" FROM axo;',
	'INSERT INTO axo SELECT MAX(id)+1, "Customer_settings_Controller", "documents", "Documents" FROM axo;',
	'INSERT INTO axo SELECT MAX(id)+1, "Customer_settings_Controller", "fees", "Fees" FROM axo;',
	'INSERT INTO axo SELECT MAX(id)+1, "Customer_settings_Controller", "requests", "Requests" FROM axo;',
	'INSERT INTO axo SELECT MAX(id)+1, "Customer_settings_Controller", "customers", "Customers" FROM axo;',
	'INSERT INTO axo SELECT MAX(id)+1, "Customer_settings_Controller", "accounts", "Accounts" FROM axo;',

	// Drop old customer tables
	'DROP TABLE IF EXISTS `customers`;',
	'DROP TABLE IF EXISTS `customers_comments`;',
	
	// Make new customers table
	"CREATE TABLE `customers` ( `id` INT NOT NULL AUTO_INCREMENT , `member_id` INT NOT NULL , `name` VARCHAR(155) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL, `username` VARCHAR(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL , `password` VARCHAR(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL , `temp_password` VARCHAR(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	// "ALTER TABLE `customers` ADD UNIQUE (`member_id`);",
	"ALTER TABLE `customers` ADD FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `customers` ADD `email` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL AFTER `name`, ADD `phone` VARCHAR(20) NOT NULL AFTER `email`;",
	"ALTER TABLE `customers` ADD `enabled` TINYINT NOT NULL DEFAULT '1' AFTER `phone`;",
	"ALTER TABLE `customers` ADD `validated` TINYINT NOT NULL DEFAULT '0' AFTER `enabled`;",

	// Edit email_queue table
	"ALTER TABLE `email_queues` ADD `customer_id` INT NULL DEFAULT NULL AFTER `hash`;",
	"ALTER TABLE `email_queues` ADD FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
	
	// Login logs
	"CREATE TABLE `customer_login_logs` ( `id` INT NOT NULL AUTO_INCREMENT , `customer_id` INT NOT NULL , `datetime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , `ip_address` VARCHAR(100) NULL DEFAULT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `customer_login_logs` ADD FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;",

	// New messages
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES (NULL, 'Zákaznická sekce - nové uživatelské heslo', NULL, NULL, NULL, '33', '1', '0');",
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES (NULL, 'Zákaznická sekce - ověřovací SMS', NULL, NULL, NULL, '34', '1', '0');",
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES (NULL, 'Zákaznická sekce - Nový požadavek', NULL, NULL, NULL, '35', '1', '0');",
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES (NULL, 'Zákaznická sekce - Změna poždavku', NULL, NULL, NULL, '36', '1', '0');",
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES (NULL, 'Zákaznická sekce - Uzavření poždavku', NULL, NULL, NULL, '37', '1', '0');",
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES (NULL, 'Zákaznická sekce - Vytvoření účtu', NULL, NULL, NULL, '38', '1', '0');",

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
	"ALTER TABLE `customer_request_comments` ADD FOREIGN KEY (`customer_request_id`) REFERENCES `customer_requests`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;", 
	"ALTER TABLE `customer_request_comments` ADD FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `customer_request_comments` CHANGE `text` `text` TEXT CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL;",

	// Add customer services table
	"CREATE TABLE `customer_services` ( `id` INT NOT NULL AUTO_INCREMENT , `name` VARCHAR(255) NOT NULL , `description` TEXT NULL DEFAULT NULL , `active_since` DATE NULL DEFAULT NULL , `active_until` DATE NULL DEFAULT NULL , `minimum_duration` INT NULL DEFAULT NULL , `maximum_duration` INT NULL DEFAULT NULL , `amount` FLOAT NOT NULL , `benefit_duration` INT NULL DEFAULT NULL, `benefit_amount` INT NULL DEFAULT NULL, `invoicing_start` INT NOT NULL , `create_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"CREATE TABLE `customer_service_fees` (`id` INT NOT NULL AUTO_INCREMENT , `customer_service_id` INT NOT NULL , `fee_id` INT NOT NULL , `type` SMALLINT NOT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `customer_service_fees` ADD FOREIGN KEY (`customer_service_id`) REFERENCES `customer_services`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;", 
	"ALTER TABLE `customer_service_fees` ADD FOREIGN KEY (`fee_id`) REFERENCES `fees`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `customer_services` CHANGE `name` `name` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL, CHANGE `description` `description` TEXT CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL;",
	"ALTER TABLE `customer_services` ADD `free_storno` TINYINT NULL DEFAULT NULL AFTER `maximum_duration`;",
	"ALTER TABLE `customer_services` ADD `default_order_id` INT NULL DEFAULT NULL AFTER `benefit_amount`;",
	"ALTER TABLE `customer_services` ADD FOREIGN KEY (`default_order_id`) REFERENCES `orders`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `customer_services` ADD `default_invoicing_type` INT NULL DEFAULT NULL AFTER `default_order_id`;",
	"ALTER TABLE `customer_services` ADD `visibility` TINYINT NOT NULL DEFAULT '0' AFTER `amount`;",
	"ALTER TABLE `customer_services` ADD `default_invoicing_period` INT NULL DEFAULT NULL AFTER `default_invoicing_type`, ADD `default_due_days` INT NULL DEFAULT NULL AFTER `default_invoicing_period`, ADD `default_account_assignment_id` INT NULL DEFAULT NULL AFTER `default_due_days`, ADD `default_invoicing_with_date` INT NULL DEFAULT NULL AFTER `default_account_assignment_id`, ADD `default_invoicing_with_number` INT NULL DEFAULT NULL AFTER `default_invoicing_with_date`, ADD `default_invoicing_grouped` INT NULL DEFAULT NULL AFTER `default_invoicing_with_number`;",
	"ALTER TABLE `customer_services` ADD `default_speed_class_id` INT NULL DEFAULT NULL AFTER `default_invoicing_grouped`;",
	"ALTER TABLE `customer_services` ADD FOREIGN KEY (`default_speed_class_id`) REFERENCES `speed_classes`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",

	// Members fees <-> customer services
	"CREATE TABLE `members_fee_customer_services` ( `id` INT NOT NULL AUTO_INCREMENT , `customer_service_id` INT NOT NULL , `name` VARCHAR(255) NOT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `members_fee_customer_services` ADD FOREIGN KEY (`customer_service_id`) REFERENCES `customer_services`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `members_fee_customer_services` ADD `create_date_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `name`;",

	// Customer authentication table
	"CREATE TABLE `customer_authentications` ( `id` INT NOT NULL AUTO_INCREMENT , `customer_id` INT NOT NULL , `phone` VARCHAR(20) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL , `token` VARCHAR(50) CHARACTER SET utf8 COLLATE utf8_bin NULL DEFAULT NULL , `state` TINYINT NOT NULL , `code` VARCHAR(6) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL , `edit_date` DATETIME on update CURRENT_TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP , `create_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `customer_authentications` ADD FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `customer_authentications` ADD `sms_message_id` INT NULL DEFAULT NULL AFTER `customer_id`;",
	"ALTER TABLE `customer_authentications` ADD FOREIGN KEY (`sms_message_id`) REFERENCES `sms_messages`(`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;",
	"ALTER TABLE `customer_authentications` ADD `expire_date` DATETIME NULL DEFAULT NULL AFTER `code`;",
	"ALTER TABLE `customer_authentications` ADD `context` TEXT NULL DEFAULT NULL AFTER `sms_message_id`;",

	// Member fees
	"ALTER TABLE `members_fees` ADD `service_id` INT NULL DEFAULT NULL AFTER `fee_id`;",
	"ALTER TABLE `members_fees` ADD FOREIGN KEY (`service_id`) REFERENCES `members_fee_customer_services`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `members_fees` ADD `benefit_amount` FLOAT NULL DEFAULT NULL AFTER `amount`, ADD `benefit_date_end` DATE NULL DEFAULT NULL AFTER `benefit_amount`;",
	"ALTER TABLE `members_fees` ADD `free_storno_date` DATE NULL DEFAULT NULL AFTER `benefit_date_end`;",
	"ALTER TABLE `members_fees` ADD `commitment_end_date` DATE NULL DEFAULT NULL AFTER `free_storno_date`;",

	// Invoice items
	"CREATE TABLE `invoice_items_members_fees` ( `invoice_item_id` INT NOT NULL , `members_fee_id` INT NOT NULL ) ENGINE = InnoDB;",
	"ALTER TABLE `invoice_items_members_fees` ADD FOREIGN KEY (`invoice_item_id`) REFERENCES `invoice_items`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;",
	"ALTER TABLE `invoice_items_members_fees` ADD FOREIGN KEY (`members_fee_id`) REFERENCES `members_fees`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",	

); // end of $upgrade_sql['1.2.0~alpha48']
