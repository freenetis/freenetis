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
 * 
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha29'] = array
(
	"CREATE TABLE IF NOT EXISTS `invoice_items_phone_invoice_users` (
		`invoice_item_id` int(11) NOT NULL,
		`phone_invoice_user_id` int(11) NOT NULL
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `invoice_items_phone_invoice_users`
		ADD INDEX (`invoice_item_id`),
		ADD INDEX ( `phone_invoice_user_id` ) ;",
	
	"ALTER TABLE `invoice_items_phone_invoice_users`
		ADD CONSTRAINT `invoice_item_id`
		FOREIGN KEY (`invoice_item_id`)
		REFERENCES `invoice_items` (`id`)
		ON DELETE CASCADE ON UPDATE RESTRICT;",

	"ALTER TABLE `invoice_items_phone_invoice_users`
		ADD CONSTRAINT `phone_invoice_user_id`
		FOREIGN KEY (`phone_invoice_user_id`)
		REFERENCES `phone_invoice_users` (`id`)
		ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"INSERT INTO invoice_items_phone_invoice_users
		SELECT id, phone_invoice_user_id
		FROM invoice_items
		WHERE phone_invoice_user_id IS NOT NULL",
	
	"ALTER TABLE `invoice_items`
		DROP FOREIGN KEY `invoice_items_ibfk_8`;",
	
	"ALTER TABLE `invoice_items`
		DROP `phone_invoice_user_id`;",
	
	"ALTER TABLE `invoice_items`
		ADD `type` INT(11) NULL DEFAULT NULL AFTER `order_id`;",
	
	"ALTER TABLE `invoice_items`
		ADD INDEX (`type`);",
	
	"UPDATE invoice_items
		SET type = 1
		WHERE members_fee_id IS NOT NULL",
	
	/*"ALTER TABLE `members_fees`
		CHANGE `invoicing_grouped` `invoicing_grouped_type` TINYINT(4) NULL DEFAULT NULL;",
	
	"UPDATE members_fees
		SET invoicing_grouped_type = 4
		WHERE invoicing_grouped_type = 1",
	
	"UPDATE members_fees
		SET invoicing_grouped_type = 1
		WHERE invoicing_grouped_type = 0",*/
	
	"ALTER TABLE `fees`
		DROP `from`,
		DROP `to`;",
	
	"ALTER TABLE `fees`
		ADD `default_amount` DOUBLE NOT NULL AFTER `special_type_id`",
	
	"UPDATE fees
		SET default_amount = fee",
	
	"ALTER TABLE `fees` DROP `fee`;",
	
	"ALTER TABLE `fees`
		ADD `default_invoicing` TINYINT (1) NOT NULL DEFAULT '0' AFTER `default_duration`,
		ADD `default_invoicing_auto` TINYINT (1) NOT NULL DEFAULT '0' AFTER `default_invoicing`,
		ADD `default_invoicing_period` TINYINT (4) NULL DEFAULT NULL AFTER `default_invoicing_auto`,
		ADD `default_invoicing_type` TINYINT (1) NULL DEFAULT NULL AFTER `default_invoicing_period`,
		ADD `default_invoicing_grouped_type` TINYINT (4) NULL DEFAULT NULL AFTER `default_invoicing_type`,
		ADD `default_invoicing_with_date` TINYINT (1) NULL DEFAULT NULL AFTER `default_invoicing_grouped_type`,
		ADD `default_account_assignment_id` INT (11) NULL DEFAULT NULL AFTER `default_invoicing_with_date`,
		ADD `default_order_id` INT (11) NULL DEFAULT NULL AFTER `default_account_assignment_id`,
		ADD `default_speed_class_id` INT (11) NULL DEFAULT NULL AFTER `default_order_id`;",
	
	"ALTER TABLE `fees` DROP FOREIGN KEY `fees_ibfk_2`;",
	
	"ALTER TABLE `fees`
		ADD INDEX (`default_invoicing`),
		ADD INDEX (`default_invoicing_auto`),
		ADD INDEX (`default_invoicing_period`),
		ADD INDEX (`default_invoicing_type`),
		ADD INDEX (`default_invoicing_grouped_type`),
		ADD INDEX (`default_invoicing_with_date`),
		ADD INDEX (`default_account_assignment_id`),
		ADD INDEX (`default_order_id`),
		ADD INDEX (`default_speed_class_id`);"
		,
	"UPDATE fees SET default_speed_class_id = speed_class_id",

	"ALTER TABLE `fees` DROP `speed_class_id`;",
	
	"ALTER TABLE `fees`
		CHANGE `name` `name` VARCHAR (255) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL;",
	
	"UPDATE fees f, enum_types et, translations t
		SET f.name = t.translated_term
		WHERE f.name LIKE '' AND f.type_id = et.id AND t.original_term LIKE et.value",
	
	"ALTER TABLE `fees`
		ADD FOREIGN KEY (`default_account_assignment_id`)
		REFERENCES `account_assignments` (`id`)
		ON DELETE SET NULL
		ON UPDATE RESTRICT;",

	"ALTER TABLE `fees`
		ADD FOREIGN KEY (`default_order_id`)
		REFERENCES `orders` (`id`)
		ON DELETE SET NULL
		ON UPDATE RESTRICT;",

	"ALTER TABLE `fees`
		ADD FOREIGN KEY (`default_speed_class_id`)
		REFERENCES `speed_classes` (`id`)
		ON DELETE SET NULL
		ON UPDATE RESTRICT;",
	
	"ALTER TABLE `members_fees`
		CHANGE `fee_amount` `amount` DOUBLE NULL DEFAULT NULL ;",
	
	"ALTER TABLE `invoice_items`
		ADD `fee_type_id` INT (11) NULL DEFAULT NULL AFTER `order_id`;",
	
	"ALTER TABLE `invoice_items`
		ADD INDEX (`fee_type_id`);",
	
	"UPDATE invoice_items ii, members_fees mf, fees f
		SET ii.fee_type_id = f.type_id
		WHERE ii.members_fee_id = mf.id AND mf.fee_id = f.id",
	
	"ALTER TABLE `invoice_items`
		DROP FOREIGN KEY `invoice_items_ibfk_7`;",
	
	"ALTER TABLE `invoice_items`
		ADD FOREIGN KEY (`fee_type_id`)
		REFERENCES `enum_types` (`id`)
		ON DELETE SET NULL
		ON UPDATE RESTRICT;",
	
	"ALTER TABLE `invoice_items` DROP `members_fee_id`;",
	
	"UPDATE members_fees mf
		SET mf.invoicing_auto = 0
		WHERE mf.invoicing_auto IS NULL",
	
	"ALTER TABLE `members_fees`
		CHANGE `invoicing_auto` `invoicing_auto` TINYINT(1) NOT NULL DEFAULT '0';",
	
	"ALTER TABLE `members_fees`
		ADD `invoicing_with_number` BOOLEAN NULL DEFAULT NULL AFTER `invoicing_with_date`;",
	
	"UPDATE members_fees
		SET invoicing_with_number = 1
		WHERE phone_group_id IS NOT NULL",
	
	"UPDATE `config`
		SET `name` = 'automatic_invoicing_issuer'
		WHERE `config`.`name` = 'automatical_issuer'",
	
	"UPDATE `config`
		SET `name` = 'automatic_invoicing_enabled'
		WHERE `config`.`name` = 'invoicing_fees_automatically_enabled';",

); // end of $upgrade_sql['1.2.0~alpha29']