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
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha8'] = array
(
	"CREATE TABLE IF NOT EXISTS `external_ids` (
		`id` int(11) NOT NULL AUTO_INCREMENT,
		`type` tinyint(4) NOT NULL,
		`value` varchar(255) COLLATE utf8_czech_ci NOT NULL,
		PRIMARY KEY (`id`),
		KEY `type` (`type`)
	) ENGINE=InnoDB  DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE IF NOT EXISTS `accounts_external_ids` (
		`account_id` int(11) NOT NULL,
		`external_id_id` int(11) NOT NULL,
		KEY `account_id` (`account_id`),
		KEY `external_id_id` (`external_id_id`),
		FOREIGN KEY (`account_id`)
			REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
		FOREIGN KEY (`external_id_id`)
			REFERENCES `external_ids` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"INSERT external_ids SELECT NULL, 1, pohoda FROM account_external_ids",
	
	"INSERT INTO accounts_external_ids
	SELECT aeid.account_id, eid.id
	FROM external_ids eid
	JOIN account_external_ids aeid ON aeid.pohoda = eid.value AND eid.type = 1",
	
	"DROP TABLE account_external_ids",
	
	"CREATE TABLE IF NOT EXISTS `account_assignments` (
	  `id` int(11) NOT NULL AUTO_INCREMENT,
	  `name` varchar(255) COLLATE utf8_czech_ci NOT NULL,
	  `base_origin_id` int(11) NOT NULL,
	  `base_destination_id` int(11) NOT NULL,
	  `standard_vat_rate_origin_id` int(11) NULL,
	  `standard_vat_rate_destination_id` int(11) NULL,
	  `first_reduced_vat_rate_origin_id` int(11) NULL,
	  `first_reduced_vat_rate_destination_id` int(11) NULL,
	  `second_reduced_vat_rate_origin_id` int(11) NULL,
	  `second_reduced_vat_rate_destination_id` int(11) NULL,
	  PRIMARY KEY (`id`),
	  KEY `base_origin_id` (`base_origin_id`),
	  KEY `base_destination_id` (`base_destination_id`),
	  KEY `standard_vat_rate_origin_id` (`standard_vat_rate_origin_id`),
	  KEY `standard_vat_rate_destination_id` (`standard_vat_rate_destination_id`),
	  KEY `first_reduced_vat_rate_origin_id` (`first_reduced_vat_rate_origin_id`),
	  KEY `first_reduced_vat_rate_destination_id` (`first_reduced_vat_rate_destination_id`),
	  KEY `second_reduced_vat_rate_origin_id` (`second_reduced_vat_rate_origin_id`),
	  KEY `second_reduced_vat_rate_destination_id` (`second_reduced_vat_rate_destination_id`),
	  FOREIGN KEY (`base_origin_id`)
			REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
	  FOREIGN KEY (`base_destination_id`)
			REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
	  FOREIGN KEY (`standard_vat_rate_origin_id`)
			REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
	  FOREIGN KEY (`standard_vat_rate_destination_id`)
			REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
	  FOREIGN KEY (`first_reduced_vat_rate_origin_id`)
			REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
	  FOREIGN KEY (`first_reduced_vat_rate_destination_id`)
			REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
	  FOREIGN KEY (`second_reduced_vat_rate_origin_id`)
			REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
	  FOREIGN KEY (`second_reduced_vat_rate_destination_id`)
			REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE IF NOT EXISTS `account_assignments_external_ids` (
		`account_assignment_id` int(11) NOT NULL,
		`external_id_id` int(11) NOT NULL,
		KEY `account_assignment_id` (`account_assignment_id`),
		KEY `external_id_id` (`external_id_id`),
		FOREIGN KEY (`account_assignment_id`)
			REFERENCES `account_assignments` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
		FOREIGN KEY (`external_id_id`)
			REFERENCES `external_ids` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `invoices`
		ADD `account_assignment_id` INT( 11 ) NULL DEFAULT NULL AFTER `account_id`,
		ADD INDEX `account_assignment_id` (`account_assignment_id`),
		ADD FOREIGN KEY (`account_assignment_id`)
			REFERENCES `account_assignments` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",

	"ALTER TABLE `invoices`
		DROP FOREIGN KEY `invoices_ibfk_2`,
		DROP `account_id`;",
	
	"ALTER TABLE `invoice_items`
		ADD `account_assignment_id` INT( 11 ) NULL DEFAULT NULL AFTER `account_id`,
		ADD INDEX `account_assignment_id` (`account_assignment_id`),
		ADD FOREIGN KEY (`account_assignment_id`)
			REFERENCES `account_assignments` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",

	"ALTER TABLE `invoice_items`
		DROP FOREIGN KEY `invoice_items_ibfk_3`,
		DROP `account_id`;",
	
	"CREATE TABLE IF NOT EXISTS `orders` (
	  `id` int(11) NOT NULL AUTO_INCREMENT,
	  `name` varchar(255) COLLATE utf8_czech_ci NOT NULL,
	  `state` tinyint(4) NOT NULL,
	  `comment` text COLLATE utf8_czech_ci,
	  PRIMARY KEY (`id`),
	  KEY `state` (`state`)
	) ENGINE=InnoDB  DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE IF NOT EXISTS `external_ids_orders` (
		`external_id_id` int(11) NOT NULL,
		`order_id` int(11) NOT NULL,
		KEY `external_id_id` (`external_id_id`),
		KEY `order_id` (`order_id`),
		FOREIGN KEY (`external_id_id`)
			REFERENCES `external_ids` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
		FOREIGN KEY (`order_id`)
			REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `invoices`
		ADD `order_id` INT(11) NULL DEFAULT NULL AFTER `account_assignment_id`,
		ADD INDEX `order_id` (`order_id`),
		ADD FOREIGN KEY (`order_id`)
			REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
	
	"ALTER TABLE `invoice_items`
		ADD `order_id` INT(11) NULL DEFAULT NULL AFTER `account_assignment_id`,
		ADD INDEX `order_id` (`order_id`),
		ADD FOREIGN KEY (`order_id`)
			REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
	
	"ALTER TABLE `members_fees`
		ADD `account_assignment_id` INT(11) NULL DEFAULT NULL AFTER `member_id`,
		ADD `order_id` INT(11) NULL DEFAULT NULL AFTER `account_assignment_id`,
		ADD `invoicing` TINYINT(1) NOT NULL DEFAULT '0' AFTER `priority`,
		ADD `invoicing_auto` TINYINT(1) NULL DEFAULT NULL AFTER `invoicing`,
		ADD INDEX `account_assignment_id` (`account_assignment_id`),
		ADD INDEX `order_id` (`order_id`),
		ADD INDEX `invoicing` (`invoicing`),
		ADD INDEX `invoicing_auto` (`invoicing_auto`),
		ADD FOREIGN KEY (`account_assignment_id`)
			REFERENCES `account_assignments` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
		ADD FOREIGN KEY (`order_id`)
			REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
	
	"ALTER TABLE `members_fees`
		CHANGE `invoicing_period` `invoicing_period` TINYINT(4) NULL DEFAULT NULL,
		CHANGE `invoicing_type` `invoicing_type` TINYINT(1) NULL DEFAULT NULL;",
	
	"INSERT INTO axo
		SELECT MAX(id)+1, 'Account_assignments_Controller', 'account_assignment', 'Account assignment' FROM axo",

	"INSERT INTO axo
		SELECT MAX(id)+1, 'Orders_Controller', 'order', 'Order' FROM axo",
	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		('38', 'Account_assignments_Controller', 'account_assignment'),
		('38', 'Orders_Controller', 'order');",
	
	"ALTER TABLE `invoice_items`
		ADD `members_fee_id` INT(11) NULL DEFAULT NULL AFTER `fee_id`,
		ADD INDEX `members_fee_id` (`members_fee_id`),
		ADD FOREIGN KEY ( `members_fee_id` )
			REFERENCES `members_fees` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
	
	"ALTER TABLE `invoice_items`
		DROP FOREIGN KEY `invoice_items_ibfk_2`,
		DROP `fee_id`;",
	
	"ALTER TABLE `fees` ADD `default_duration` INT(11) NOT NULL DEFAULT '0';",
	
	"ALTER TABLE `invoices` ADD `text` TEXT NOT NULL AFTER `assoc_email`;",
	
	"ALTER TABLE `members`
		ADD `contract_nr` VARCHAR(255) NULL DEFAULT NULL AFTER `id`,
		ADD UNIQUE (`contract_nr`);",
); // end of $upgrade_sql['1.2.0~alpha8']