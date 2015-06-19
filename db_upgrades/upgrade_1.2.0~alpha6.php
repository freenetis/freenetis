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
 * @author Jan Dubina
 */
$upgrade_sql['1.2.0~alpha6'] = array
(
	/*						MEMBERS FEES									*/
	// Add invoicing period and type column
	"ALTER TABLE `members_fees`  
		ADD `invoicing_period` TINYINT(4) NOT NULL DEFAULT '1' AFTER `priority`, 
		ADD `invoicing_type` TINYINT(1) NOT NULL DEFAULT '1' AFTER `invoicing_period`;",
	
	// Add new fee type - service and its translation
	"INSERT INTO `enum_types` (`id`, `type_id`, `value`, `read_only`) VALUES (NULL, '6', 'service', '1');",
	"INSERT INTO `translations` (`id`, `original_term`, `translated_term`, `lang`) VALUES (NULL, 'service', 'služba', 'cs');",
	
	/*						VAT RATES										*/
	// Create new table - used as key in other tables (invoices, vouchers, ...)
	// instead of numeric vat percent value
	"CREATE TABLE `vat_rates` 
	(
		`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, 
		`name` VARCHAR(50) NOT NULL, 
		`valid_from` DATE NOT NULL, 
		`valid_to` DATE NOT NULL, 
		`type` TINYINT NOT NULL, 
		`vat_rate` DOUBLE NOT NULL, 
		`vat_rate_perc` DOUBLE NOT NULL
	) ENGINE = InnoDB;",
	
	// Add default values
	"INSERT INTO `vat_rates` 
		(`name`, `valid_from`, `valid_to`, `type`, `vat_rate`, `vat_rate_perc`) 
		VALUES 
		('Nulová sazba DPH', '2004-05-01', '2020-12-31', 1, 0, 0),
		('Snížená sazba DPH 2013', '2013-01-01', '2020-12-31', 2, 0.15, 15),
		('Standardní sazba DPH 2013', '2013-01-01', '2020-12-31', 3, 0.21, 21),
		('Standardní sazba DPH 2004-2009', '2004-05-01', '2009-12-31', 3, 0.19, 19),
		('Standardní sazba DPH 2010-2012', '2010-01-01', '2012-12-31', 3, 0.20, 20),
		('Snížená sazba DPH 2004-2007', '2004-05-01', '2007-12-31', 2, 0.05, 5),
		('Snížená sazba DPH 2008-2009', '2008-01-01', '2009-12-31', 2, 0.09, 9),
		('Snížená sazba DPH 2010-2011', '2010-01-01', '2011-12-31', 2, 0.1, 10),
		('Snížená sazba DPH 2010-2012', '2012-01-01', '2012-12-31', 2, 0.14, 14);",
	
	/*						INVOICES										*/
	// Add new columns
	"ALTER TABLE `invoices`  
		ADD `payment_method` TINYINT NOT NULL DEFAULT '0' AFTER `invoice_type`, 
		ADD `discount` DOUBLE NOT NULL DEFAULT '0' AFTER `vat`, 
		ADD `automatically_generated` TINYINT(1) NOT NULL DEFAULT '0' AFTER `invoice_type`, 
		ADD `status` TINYINT(4) NOT NULL DEFAULT '1' AFTER `automatically_generated`,
		ADD `spec_sym` DOUBLE NULL DEFAULT NULL AFTER `con_sym`,
		ADD `account_id` INT(11) NULL AFTER `member_id`,
		ADD `sequence_id` INT(11) NOT NULL AFTER `account_id`,
		ADD `rounding_transfer_id` INT(11) NULL AFTER `sequence_id`,
		ADD `rounding_type` TINYINT NOT NULL DEFAULT '1' AFTER `invoice_type`,
		ADD `assoc_name` VARCHAR(100) NOT NULL AFTER `email`,  
		ADD `assoc_street` VARCHAR(30) NOT NULL AFTER `assoc_name`,  
		ADD `assoc_street_number` VARCHAR(50) NOT NULL AFTER `assoc_street`,  
		ADD `assoc_town` VARCHAR(50) NOT NULL AFTER `assoc_street_number`,  
		ADD `assoc_zip_code` VARCHAR(10) NOT NULL AFTER `assoc_town`,  
		ADD `assoc_country_id` SMALLINT(6) NOT NULL AFTER `assoc_zip_code`,  
		ADD `assoc_organization_identifier` VARCHAR(20) NULL AFTER `assoc_country_id`,  
		ADD `assoc_vat_organization_identifier` VARCHAR(30) NULL AFTER `assoc_organization_identifier`, 
		ADD `assoc_phone_number` VARCHAR(15) NULL AFTER `assoc_vat_organization_identifier`,  
		ADD `assoc_email` VARCHAR(255) NULL AFTER `assoc_phone_number`,
		ADD `issuer_id` INT(11) NULL;",
	
	// Modify existing columns
	"ALTER TABLE `invoices` 
		CHANGE `invoice_nr` `invoice_nr` VARCHAR(20) NOT NULL,
		CHANGE `partner_name` `partner_name` VARCHAR(100) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL,
		CHANGE `var_sym` `var_sym` DOUBLE NULL DEFAULT NULL,
		CHANGE `partner_street` `partner_street` VARCHAR(30) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL, 
		CHANGE `partner_street_number` `partner_street_number` VARCHAR(50) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL, 
		CHANGE `partner_town` `partner_town` VARCHAR(50) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL, 
		CHANGE `partner_zip_code` `partner_zip_code` VARCHAR(10) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL, 
		CHANGE `partner_country` `partner_country_id` SMALLINT(6) NOT NULL,
		CHANGE `organization_identifier` `partner_organization_identifier` VARCHAR(20) CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL, 
		CHANGE `vat_organization_identifier` `partner_vat_organization_identifier` VARCHAR(30) CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL, 
		CHANGE `phone_number` `partner_phone_number` VARCHAR(15) CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL, 
		CHANGE `email` `partner_email` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL;",
	
	"UPDATE invoices i, config c
		SET i.assoc_country_id = c.value, i.partner_country_id = c.value
		WHERE c.name LIKE 'default_country'",
	
	// Add indexes
	"ALTER TABLE `invoices` 
		ADD INDEX `account_id` (`account_id`),
		ADD INDEX `rounding_transfer_id` (`rounding_transfer_id`),
		ADD INDEX `assoc_country_id` (`assoc_country_id`),
		ADD INDEX `partner_country_id` (`partner_country_id`),
		ADD INDEX `issuer_id` (`issuer_id`);",
	
	// Add foreign keys
	"ALTER TABLE `invoices` 
		ADD FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE SET NULL,
		ADD FOREIGN KEY (`rounding_transfer_id`) REFERENCES `transfers`(`id`) ON DELETE SET NULL,
		ADD FOREIGN KEY (`partner_country_id`) REFERENCES `countries`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`assoc_country_id`) REFERENCES `countries`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`issuer_id`) REFERENCES `users`(`id`) ON DELETE SET NULL;",
	
	// Invoice items
	// Add new columns
	"ALTER TABLE `invoice_items` 
		ADD `vat_included` TINYINT(1) NOT NULL DEFAULT '0' AFTER `price`,
		ADD `fee_id` INT(11) NULL AFTER `invoice_id`,
		ADD `account_id` INT(11) NULL AFTER `fee_id`;",
	
	// Modify existing columns
	"ALTER TABLE `invoice_items` CHANGE `vat` `vat_rate_id` INT(11) NOT NULL;",
	
	"UPDATE invoice_items SET vat_rate_id = 3",
	
	// Add indexes
	"ALTER TABLE `invoice_items` 	
		ADD INDEX `fee_id` (`fee_id`),
		ADD INDEX `account_id` (`account_id`),
		ADD INDEX `vat_rate_id` (`vat_rate_id`);",
	
	// Add foreign keys
	"ALTER TABLE `invoice_items` 
		ADD FOREIGN KEY (`fee_id`) REFERENCES `fees`(`id`) ON DELETE SET NULL,
		ADD FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE SET NULL,
		ADD FOREIGN KEY (`vat_rate_id`) REFERENCES `vat_rates`(`id`) ON DELETE CASCADE;",
	
	// Update invoice items table
	"ALTER TABLE `invoice_items` 
		CHANGE `code` `code` VARCHAR(100) CHARACTER SET utf8 COLLATE utf8_czech_ci NULL;",
	
	/*						COUNTRIES										*/
	// Add new Column with ISO alpha-2 code
	"ALTER TABLE `countries`  
		ADD `country_iso2` CHAR(2) NOT NULL COMMENT 'ISO 3166-1 alpha-2' AFTER `country_iso`;",
	
	// Update alpha-2 values with alpha-3 - sometimes they are equal
	"UPDATE countries 
		SET `country_iso2` = `country_iso`;",
	
	// Update the rest that differs
	"UPDATE `countries` SET `country_iso2` = 'AD' WHERE `countries`.`id` = 5;",
	"UPDATE `countries` SET `country_iso2` = 'AO' WHERE `countries`.`id` = 6;",
	"UPDATE `countries` SET `country_iso2` = 'AQ' WHERE `countries`.`id` = 8;",
	"UPDATE `countries` SET `country_iso2` = 'AG' WHERE `countries`.`id` = 9;",
	"UPDATE `countries` SET `country_iso2` = 'AM' WHERE `countries`.`id` = 11;",
	"UPDATE `countries` SET `country_iso2` = 'AW' WHERE `countries`.`id` = 12;",
	"UPDATE `countries` SET `country_iso2` = 'AT' WHERE `countries`.`id` = 14;",
	"UPDATE `countries` SET `country_iso2` = 'BS' WHERE `countries`.`id` = 16;",
	"UPDATE `countries` SET `country_iso2` = 'BB' WHERE `countries`.`id` = 19;",
	"UPDATE `countries` SET `country_iso2` = 'BY' WHERE `countries`.`id` = 20;",
	"UPDATE `countries` SET `country_iso2` = 'BZ' WHERE `countries`.`id` = 22;",
	"UPDATE `countries` SET `country_iso2` = 'BJ' WHERE `countries`.`id` = 23;",
	"UPDATE `countries` SET `country_iso2` = 'BA' WHERE `countries`.`id` = 27;",
	"UPDATE `countries` SET `country_iso2` = 'BN' WHERE `countries`.`id` = 32;",
	"UPDATE `countries` SET `country_iso2` = 'BI' WHERE `countries`.`id` = 36;",
	"UPDATE `countries` SET `country_iso2` = 'CV' WHERE `countries`.`id` = 40;",
	"UPDATE `countries` SET `country_iso2` = 'KY' WHERE `countries`.`id` = 41;",
	"UPDATE `countries` SET `country_iso2` = 'CF' WHERE `countries`.`id` = 42;",
	"UPDATE `countries` SET `country_iso2` = 'TD' WHERE `countries`.`id` = 43;",
	"UPDATE `countries` SET `country_iso2` = 'CL' WHERE `countries`.`id` = 44;",
	"UPDATE `countries` SET `country_iso2` = 'CN' WHERE `countries`.`id` = 45;",
	"UPDATE `countries` SET `country_iso2` = 'KM' WHERE `countries`.`id` = 49;",
	"UPDATE `countries` SET `country_iso2` = 'CK' WHERE `countries`.`id` = 50;",
	"UPDATE `countries` SET `country_iso2` = 'CD' WHERE `countries`.`id` = 56;",
	"UPDATE `countries` SET `country_iso2` = 'DK' WHERE `countries`.`id` = 57;",
	"UPDATE `countries` SET `country_iso2` = 'SV' WHERE `countries`.`id` = 63;",
	"UPDATE `countries` SET `country_iso2` = 'GQ' WHERE `countries`.`id` = 64;",
	"UPDATE `countries` SET `country_iso2` = 'EE' WHERE `countries`.`id` = 66;",
	"UPDATE `countries` SET `country_iso2` = 'FK' WHERE `countries`.`id` = 68;",
	"UPDATE `countries` SET `country_iso2` = 'FO' WHERE `countries`.`id` = 69;",
	"UPDATE `countries` SET `country_iso2` = 'PF' WHERE `countries`.`id` = 73;",
	"UPDATE `countries` SET `country_iso2` = 'GL' WHERE `countries`.`id` = 81;",
	"UPDATE `countries` SET `country_iso2` = 'GD' WHERE `countries`.`id` = 82;",
	"UPDATE `countries` SET `country_iso2` = 'GN' WHERE `countries`.`id` = 85;",
	"UPDATE `countries` SET `country_iso2` = 'GW' WHERE `countries`.`id` = 86;",
	"UPDATE `countries` SET `country_iso2` = 'GY' WHERE `countries`.`id` = 87;",
	"UPDATE `countries` SET `country_iso2` = 'IQ' WHERE `countries`.`id` = 97;",
	"UPDATE `countries` SET `country_iso2` = 'IE' WHERE `countries`.`id` = 98;",
	"UPDATE `countries` SET `country_iso2` = 'IL' WHERE `countries`.`id` = 100;",
	"UPDATE `countries` SET `country_iso2` = 'JM' WHERE `countries`.`id` = 103;",
	"UPDATE `countries` SET `country_iso2` = 'KZ' WHERE `countries`.`id` = 107;",
	"UPDATE `countries` SET `country_iso2` = 'LR' WHERE `countries`.`id` = 116;",
	"UPDATE `countries` SET `country_iso2` = 'LY' WHERE `countries`.`id` = 117;",
	"UPDATE `countries` SET `country_iso2` = 'MO' WHERE `countries`.`id` = 121;",
	"UPDATE `countries` SET `country_iso2` = 'MG' WHERE `countries`.`id` = 123;",
	"UPDATE `countries` SET `country_iso2` = 'MV' WHERE `countries`.`id` = 126;",
	"UPDATE `countries` SET `country_iso2` = 'MT' WHERE `countries`.`id` = 128;",
	"UPDATE `countries` SET `country_iso2` = 'YT' WHERE `countries`.`id` = 132;",
	"UPDATE `countries` SET `country_iso2` = 'MX' WHERE `countries`.`id` = 133;",
	"UPDATE `countries` SET `country_iso2` = 'ME' WHERE `countries`.`id` = 138;",
	"UPDATE `countries` SET `country_iso2` = 'MZ' WHERE `countries`.`id` = 141;",
	"UPDATE `countries` SET `country_iso2` = 'NU' WHERE `countries`.`id` = 152;",
	"UPDATE `countries` SET `country_iso2` = 'MP' WHERE `countries`.`id` = 155;",
	"UPDATE `countries` SET `country_iso2` = 'PK' WHERE `countries`.`id` = 158;",
	"UPDATE `countries` SET `country_iso2` = 'PW' WHERE `countries`.`id` = 159;",
	"UPDATE `countries` SET `country_iso2` = 'PG' WHERE `countries`.`id` = 161;",
	"UPDATE `countries` SET `country_iso2` = 'PY' WHERE `countries`.`id` = 162;",
	"UPDATE `countries` SET `country_iso2` = 'PN' WHERE `countries`.`id` = 165;",
	"UPDATE `countries` SET `country_iso2` = 'PL' WHERE `countries`.`id` = 166;",
	"UPDATE `countries` SET `country_iso2` = 'PT' WHERE `countries`.`id` = 167;",
	"UPDATE `countries` SET `country_iso2` = 'CD' WHERE `countries`.`id` = 170;",
	"UPDATE `countries` SET `country_iso2` = 'MF' WHERE `countries`.`id` = 178;",
	"UPDATE `countries` SET `country_iso2` = 'PM' WHERE `countries`.`id` = 179;",
	"UPDATE `countries` SET `country_iso2` = 'SN' WHERE `countries`.`id` = 185;",
	"UPDATE `countries` SET `country_iso2` = 'RS' WHERE `countries`.`id` = 186;",
	"UPDATE `countries` SET `country_iso2` = 'SC' WHERE `countries`.`id` = 187;",
	"UPDATE `countries` SET `country_iso2` = 'SK' WHERE `countries`.`id` = 190;",
	"UPDATE `countries` SET `country_iso2` = 'SI' WHERE `countries`.`id` = 191;",
	"UPDATE `countries` SET `country_iso2` = 'SB' WHERE `countries`.`id` = 192;",
	"UPDATE `countries` SET `country_iso2` = 'KR' WHERE `countries`.`id` = 195;",
	"UPDATE `countries` SET `country_iso2` = 'SR' WHERE `countries`.`id` = 199;",
	"UPDATE `countries` SET `country_iso2` = 'SZ' WHERE `countries`.`id` = 201;",
	"UPDATE `countries` SET `country_iso2` = 'SE' WHERE `countries`.`id` = 202;",
	"UPDATE `countries` SET `country_iso2` = 'TN' WHERE `countries`.`id` = 214;",
	"UPDATE `countries` SET `country_iso2` = 'TR' WHERE `countries`.`id` = 215;",
	"UPDATE `countries` SET `country_iso2` = 'TM' WHERE `countries`.`id` = 216;",
	"UPDATE `countries` SET `country_iso2` = 'TV' WHERE `countries`.`id` = 218;",
	"UPDATE `countries` SET `country_iso2` = 'UA' WHERE `countries`.`id` = 220;",
	"UPDATE `countries` SET `country_iso2` = 'AE' WHERE `countries`.`id` = 221;",
	"UPDATE `countries` SET `country_iso2` = 'UY' WHERE `countries`.`id` = 224;",
	"UPDATE `countries` SET `country_iso2` = 'WF' WHERE `countries`.`id` = 230;",
	"UPDATE `countries` SET `country_iso2` = 'EH' WHERE `countries`.`id` = 231;",
	
	/*						SEQUENCES										*/
	// Create new table - used to generate invoice and voucher numbers
	"CREATE TABLE `sequences` 
	(
		`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, 
		`name` VARCHAR(100) NOT NULL, `prefix` VARCHAR(20) NOT NULL, 
		`starting_value` INT(11) NOT NULL DEFAULT '0',
		`num_length` TINYINT NOT NULL DEFAULT '5',
		`active` TINYINT(1) NOT NULL DEFAULT '1',
		`type` TINYINT(4) NOT NULL
	) ENGINE = InnoDB;",
	
	/*						VOUCHERS										*/
	// Add new table
	"CREATE TABLE `vouchers` 
	(
		`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, 
		`member_id` INT(11) NULL, 
		`account_id` INT(11) NULL,
		`cash_id` INT(11) NULL,
		`rounding_transfer_id` INT(11) NULL,
		`partner_company` VARCHAR(100) NULL, 
		`partner_name` VARCHAR(100) NULL, 
		`partner_street` VARCHAR(30) NOT NULL, 
		`partner_street_number` VARCHAR(50) NOT NULL, 
		`partner_town` VARCHAR(50) NOT NULL, 
		`partner_zip_code` VARCHAR(10) NOT NULL, 
		`partner_country_id` SMALLINT(6) NOT NULL, 
		`partner_organization_identifier` VARCHAR(20) NULL, 
		`partner_vat_organization_identifier` VARCHAR(30) NULL, 
		`assoc_name` VARCHAR(100) NOT NULL, 
		`assoc_street` VARCHAR(30) NOT NULL, 
		`assoc_street_number` VARCHAR(50) NOT NULL, 
		`assoc_town` VARCHAR(50) NOT NULL, 
		`assoc_zip_code` VARCHAR(10) NOT NULL, 
		`assoc_country_id` SMALLINT(6) NOT NULL, 
		`assoc_organization_identifier` VARCHAR(20) NULL, 
		`assoc_vat_organization_identifier` VARCHAR(30) NULL, 
		`assoc_phone_number` VARCHAR(15) NULL,
		`assoc_email` VARCHAR(255) NULL, 
		`sequence_id` INT(11) NOT NULL, 
		`voucher_nr` VARCHAR(20) NOT NULL, 
		`voucher_type` TINYINT(1) NOT NULL, 
		`automatically_generated` TINYINT(1) NOT NULL DEFAULT '0',
		`date_issued` DATE NOT NULL,
		`date_paid` DATE NOT NULL,
		`currency` VARCHAR(3) NOT NULL,
		`text` VARCHAR(255) NULL,
		`note` VARCHAR(255) NULL,
		`issuer_id` INT(11) NULL
	) ENGINE = InnoDB;",
	
	// Add indexes
	"ALTER TABLE `vouchers` 
		ADD INDEX `member_id` (`member_id`),
		ADD INDEX `issuer_id` (`issuer_id`),
		ADD INDEX `partner_country_id` (`partner_country_id`),
		ADD INDEX `assoc_country_id` (`assoc_country_id`),
		ADD INDEX `sequence_id` (`sequence_id`),
		ADD INDEX `account_id` (`account_id`),
		ADD INDEX `cash_id` (`cash_id`),
		ADD INDEX `rounding_transfer_id` (`rounding_transfer_id`);",
	
	// Add foreign key
	"ALTER TABLE `vouchers` 
		ADD FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`partner_country_id`) REFERENCES `countries`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`assoc_country_id`) REFERENCES `countries`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`sequence_id`) REFERENCES `sequences`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`issuer_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
		ADD FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE SET NULL,
		ADD FOREIGN KEY (`cash_id`) REFERENCES `accounts`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`rounding_transfer_id`) REFERENCES `transfers`(`id`) ON DELETE SET NULL;",
	
	// Create voucher items table
	"CREATE TABLE `voucher_items` 
	(
		`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, 
		`voucher_id` INT(11) NULL, 
		`account_id` INT(11) NULL, 
		`name` VARCHAR(255) NULL, 
		`code` VARCHAR(100) NULL, 
		`quantity` DOUBLE NOT NULL, 
		`price` DOUBLE NOT NULL, 
		`vat_included` TINYINT(1) NOT NULL DEFAULT '0', 
		`vat_rate_id` INT(11) NOT NULL
	) ENGINE = InnoDB;",
	
	// Add indexes
	"ALTER TABLE `voucher_items` ADD INDEX `voucher_id` (`voucher_id`),
		ADD INDEX `account_id` (`account_id`),
		ADD INDEX `vat_rate_id` (`vat_rate_id`);",
	
	// Add foreign keys
	"ALTER TABLE `voucher_items` 
		ADD FOREIGN KEY (`voucher_id`) REFERENCES `vouchers`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE SET NULL,
		ADD FOREIGN KEY (`vat_rate_id`) REFERENCES `vat_rates`(`id`) ON DELETE CASCADE;",

	/*						INVOICE ITEMS TRANFERS							*/
	// used to link invoice items with double-entry bookkeeping transfers
	"CREATE TABLE `invoice_items_transfers` 
	(
		`invoice_item_id` INT(11) NOT NULL, 
		`transfer_id` INT(11) NOT NULL, 
		PRIMARY KEY (`invoice_item_id`, `transfer_id`)
	) ENGINE = InnoDB;",
	
	"ALTER TABLE `invoice_items_transfers` 
		ADD INDEX `transfer_id` (`transfer_id`);",
	
	"ALTER TABLE `invoice_items_transfers` 
		ADD FOREIGN KEY (`invoice_item_id`) REFERENCES `invoice_items`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`transfer_id`) REFERENCES `transfers`(`id`) ON DELETE CASCADE;",
	
	/*						VOUCHER ITEMS TRANFERS							*/
	// used to link voucher items with double-entry bookkeeping transfers
	"CREATE TABLE `voucher_items_transfers` 
	(
		`voucher_item_id` INT(11) NOT NULL, 
		`transfer_id` INT(11) NOT NULL, 
		PRIMARY KEY (`voucher_item_id`, `transfer_id`)
	) ENGINE = InnoDB;",
	
	"ALTER TABLE `voucher_items_transfers` 
		ADD INDEX `transfer_id` (`transfer_id`);",
	
	"ALTER TABLE `voucher_items_transfers` 
		ADD FOREIGN KEY (`voucher_item_id`) REFERENCES `voucher_items`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`transfer_id`) REFERENCES `transfers`(`id`) ON DELETE CASCADE;",
	
	/*						ACCOUNT EXTERNAL IDS							*/
	// used to store aliases of Freenetis accounts in other applications
	"CREATE TABLE `account_external_ids` 
	(
		`id` INT(11) NOT NULL AUTO_INCREMENT, 
		`account_id` INT(11) NOT NULL, 
		`pohoda` VARCHAR(20) NULL, 
		PRIMARY KEY (`id`)
	) ENGINE = InnoDB;",
	
	"ALTER TABLE `account_external_ids` 
		ADD INDEX `account_id` (`account_id`);",
	
	"ALTER TABLE `account_external_ids` 
		ADD FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE CASCADE;",

	/*						VOIP											*/
	// Add support for more then one provider
	"ALTER TABLE `voip_sips`  ADD `provider` TINYINT(1) NOT NULL;",
	"UPDATE `voip_sips` SET `provider` = '1';",
	
	// Update settings
	"UPDATE `config` 
		SET `name` = 'voip_tariff_voip_nfx' 
		WHERE `config`.`name` = 'voip_tariff_voip';",
	
	/*						INVOICE TEMPLATES								*/
	// Add new columns
	"ALTER TABLE `invoice_templates` 
		ADD `cus_vat_organization_identifier` VARCHAR(255) NOT NULL AFTER `cus_organization_identifier`,
		ADD `payment_method` VARCHAR(255) NULL AFTER `invoice_type_issued`,
		ADD `spec_sym` VARCHAR(255) NULL AFTER `con_sym`,
		ADD `prices` VARCHAR(255) NULL AFTER `note`, 
		ADD `vat_rate_perc` VARCHAR(255) NULL AFTER `prices`,  
		ADD `price_none` TEXT NULL AFTER `vat_rate_perc`,  
		ADD `price_low` VARCHAR(255) NULL AFTER `price_none`,  
		ADD `price_high` VARCHAR(255) NULL AFTER `price_low`,
		ADD `price_low_vat` VARCHAR(255) NULL AFTER `price_low`,
		ADD `price_high_vat` VARCHAR(255) NULL AFTER `price_high`,
		ADD `rounding_type` VARCHAR(255) NULL AFTER `price_high_vat`,  
		ADD `rounding_amount` VARCHAR(255) NULL AFTER `rounding_type`,
		ADD `export` TINYINT NOT NULL DEFAULT '1' AFTER `type`,  
		ADD `export_group` TINYINT NOT NULL DEFAULT '0' AFTER `export`,  
		ADD `export_assoc_only` TINYINT NOT NULL DEFAULT '0' AFTER `export_group`,  
		ADD `import` TINYINT NOT NULL DEFAULT '0' AFTER `export_assoc_only`,
		ADD `export_method` VARCHAR(100) NULL DEFAULT NULL AFTER `import`;",
	
	// Drop columns
	"ALTER TABLE `invoice_templates` 
		DROP `vat_variables`, 
		DROP `price_vat`;",
	
	// Update invoice templates
	// ED system invoice
	"UPDATE `invoice_templates` 
		SET `name` = 'ED system invoice',
			`export` = '0', 
			`import` = '1',
			`sup_vat_organization_identifier` = 'string(''CZ47974516'')'
		WHERE `invoice_templates`.`id` = 1;",
	
	// eForm invoice
	"UPDATE `invoice_templates` 
		SET `name` = 'eForm invoice',
			`sup_company` = 'string(./supplier/company)', 
			`sup_name` = 'string(./supplier/name)', 
			`sup_street` = 'string(./supplier/street)', 
			`sup_town` = 'string(./supplier/city)', 
			`sup_zip_code` = 'string(./supplier/psc)', 
			`sup_organization_identifier` = 'string(./supplier/ico)', 
			`sup_vat_organization_identifier` = 'string(./supplier/dic)', 
			`sup_phone_number` = 'string(./supplier/tel)', 
			`sup_email` = 'string(./supplier/email)', 
			`cus_company` = 'string(./customer/company)', 
			`cus_name` = 'string(./customer/name)', 
			`cus_street` = 'string(./customer/street)', 
			`cus_town` = 'string(./customer/city)', 
			`cus_zip_code` = 'string(./customer/psc)', 
			`cus_organization_identifier` = 'string(./customer/ico)', 
			`cus_vat_organization_identifier` = 'string(./customer/dic)', 
			`cus_phone_number` = 'string(./customer/tel)', 
			`cus_email` = 'string(./customer/email)', 
			`payment_method` = 'string(./payment/@paytype)', 
			`invoice_nr` = 'string(./documentTax/@number)', 
			`account_nr` = 'concat(substring(concat(./payment/@accountNo, ''/'', string(./payment/@bankCode)), 1 div boolean(boolean(./payment/@accountNo) and boolean(string(./payment/@bankCode)))), substring(string(''''), 1 div not(boolean(boolean(./payment/@accountNo) and boolean(string(./payment/@bankCode))))))', 
			`var_sym` = 'string(./documentTax/@symVar)', 
			`con_sym` = 'string(./documentTax/@symConst)', 
			`spec_sym` = 'string(./documentTax/@symSpec)', 
			`date_inv` = 'string(./documentTax/@date)', 
			`date_due` = 'string(./documentTax/@dateDue)', 
			`date_vat` = 'string(./documentTax/@dateTax)', 
			`vat` = 'number(concat(substring(1, 1 div boolean(./payment[@payVAT=''yes''])), substring(0, 1 div not(boolean(./payment[@payVAT=''yes''])))))', 
			`order_nr` = 'string(./documentTax/@numberOrder)', 
			`note` = 'string(./documentTax)', 
			`price_none` = 'string(./pricesTax/@priceNone)', 
			`price_low` = 'string(./pricesTax/@priceLow)', 
			`price_low_vat` = 'string(./pricesTax/@priceLowVAT)', 
			`price_high` = 'string(./pricesTax/@priceHigh)', 
			`price_high_vat` = 'string(./pricesTax/@priceHighVAT)', 
			`items` = './invoiceItem', `item_vat` = 'string(./@rateVAT)',
			`rounding_type` = 'string(./pricesTax/@priceRound)', 
			`rounding_amount` = 'string(./pricesTax/@roundingDocument)',
			`export_assoc_only` = '1', 
			`import` = '1',
			`export_method` = 'invoice_eform'
		WHERE `invoice_templates`.`id` = 2;",
	
	// ISDOC invoice
	"UPDATE `invoice_templates` 
		SET `name` = 'ISDOC invoice',
			`sup_vat_organization_identifier` = 'string(./i:AccountingSupplierParty/i:Party/i:PartyTaxScheme/i:CompanyID)', 
			`cus_vat_organization_identifier` = 'string(./i:AccountingCustomerParty/i:Party/i:PartyTaxScheme/i:CompanyID)', 
			`payment_method` = 'string(./i:PaymentMeans/i:Payment/i:PaymentMeansCode)', 
			`spec_sym` = 'string(./i:PaymentMeans/i:Payment/i:Details/i:SpecificSymbol)',
			`order_nr` = 'string(./i:OrderReferences/i:OrderReference/i:ExternalOrderID)',
			`price` = 'string(./i:TaxableAmount)',
			`prices` = './i:TaxTotal/*', 
			`vat_rate_perc` = 'string(./i:TaxableAmount/i:TaxCategory/i:Percent)',
			`rounding_amount` = 'string(./i:LegalMonetaryTotal/i:PayableRoundingAmount)',
			`import` = '1',
			`export_method` = 'invoice_isdoc'
		WHERE `invoice_templates`.`id` = 3;",
	
	// Pohoda XML invoice
	"UPDATE `invoice_templates` 
		SET `name` = 'Pohoda XML invoice',
			`sup_vat_organization_identifier` = 'string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:dic)', 
			`cus_vat_organization_identifier` = 'string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:dic)', 
			`payment_method` = 'string(./inv:invoice/inv:invoiceHeader/inv:paymentType/typ:paymentType)', 
			`spec_sym` = 'string(./inv:invoice/inv:invoiceHeader/inv:symSpec)',
			`price` = NULL,
			`price_none` = 'concat(substring(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceNone, 1 div boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency)), substring(./inv:invoice/inv:invoiceSummary/inv:foreignCurrency/typ:priceSum, 1 div not(boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency))))', 
			`price_low` = 'string(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceLow)', 
			`price_low_vat` = 'string(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceLowVAT)',
			`price_high` = 'string(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceHigh)',
			`price_high_vat` = 'string(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceHighVAT)',
			`account_nr` = 'concat(substring(concat(./inv:invoice/inv:invoiceHeader/inv:account/typ:accountNo, ''/'', ./inv:invoice/inv:invoiceHeader/inv:account/typ:bankCode), 1 div boolean(boolean(./inv:invoice/inv:invoiceHeader/inv:account/typ:accountNo) and boolean(./inv:invoice/inv:invoiceHeader/inv:account/typ:bankCode))), substring(concat(substring(concat(./inv:invoice/inv:invoiceHeader/inv:paymentAccount/typ:accountNo, ''/'', ./inv:invoice/inv:invoiceHeader/inv:paymentAccount/typ:bankCode), 1 div boolean(boolean(./inv:invoice/inv:invoiceHeader/inv:paymentAccount/typ:accountNo) and boolean(./inv:invoice/inv:invoiceHeader/inv:paymentAccount/typ:bankCode))), substring(string(''''), 1 div not(boolean(boolean(./inv:invoice/inv:invoiceHeader/inv:paymentAccount/typ:accountNo) and boolean(./inv:invoice/inv:invoiceHeader/inv:paymentAccount/typ:bankCode))))), 1 div not(boolean(boolean(./inv:invoice/inv:invoiceHeader/inv:account/typ:accountNo) and boolean(./inv:invoice/inv:invoiceHeader/inv:account/typ:bankCode)))))',
			`rounding_type` = 'string(./inv:invoice/inv:invoiceSummary/inv:roundingDocument)', 
			`rounding_amount` = 'string(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:round/typ:priceRound)',
			`charset` = 'CP852',
			`export_group` = '1', 
			`export_assoc_only` = '1', 
			`import` = '1',
			`export_method` = 'invoice_pxml',
			`end_tag` = '<\/xml>'
		WHERE `invoice_templates`.`id` = 4;",
	
	// Pohoda DBase invoice
	"UPDATE `invoice_templates` 
		SET `name` = 'Pohoda DBase invoice (issued)',
			`invoice_type` = '1',
			`export_group` = '1', 
			`export_assoc_only` = '1', 
			`import` = '1',
			`export_method` = 'invoice_dbf/1'
		WHERE `invoice_templates`.`id` = 5;",
	"UPDATE `invoice_templates`
		SET `name` = 'Pohoda DBase invoice (received)',
			`invoice_type` = '2',
			`export_group` = '1', 
			`export_assoc_only` = '1', 
			`import` = '1',
			`export_method` = 'invoice_dbf/2'
		WHERE `invoice_templates`.`id` = 6;",
	
	// Add a record for HTML and PDF invoice
	"INSERT INTO `invoice_templates` 
			(`id`, `name`, `invoices`, `sup_company`, `sup_name`, `sup_street`, `sup_street_number`, `sup_town`, `sup_zip_code`, `sup_country`, `sup_organization_identifier`, `sup_vat_organization_identifier`, `sup_phone_number`, `sup_email`, `cus_company`, `cus_name`, `cus_street`, `cus_street_number`, `cus_town`, `cus_zip_code`, `cus_country`, `cus_organization_identifier`, `cus_vat_organization_identifier`, `cus_phone_number`, `cus_email`, `org_id`, `invoice_nr`, `invoice_type`, `invoice_type_issued`, `payment_method`, `account_nr`, `var_sym`, `con_sym`, `spec_sym`, `date_inv`, `date_due`, `date_vat`, `vat`, `order_nr`, `currency`, `note`, `prices`, `vat_rate_perc`, `price_none`, `price_low`, `price_low_vat`, `price_high`, `price_high_vat`, `rounding_type`, `rounding_amount`, `items`, `item_name`, `item_code`, `item_quantity`, `item_price`, `item_vat`, `charset`, `namespace`, `type`, `export`, `export_group`, `export_assoc_only`, `import`, `export_method`, `begin_tag`, `end_tag`) 
		VALUES 
			(NULL, 'HTML invoice', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, '', NULL, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '5', '1', '0', '0', '0', 'invoice_html', NULL, NULL), 
			(NULL, 'PDF invoice', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, '', NULL, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '6', '1', '0', '0', '0', 'invoice_pdf', NULL, NULL);",
	
	/*						PHONE GROUPS									*/
	// used to group more phone numbers on one invoice
	// Create table
	"CREATE TABLE `phone_groups` 
	(
		`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, 
		`member_id` INT(11) NOT NULL, 
		`name` VARCHAR(200) NOT NULL, 
		`type` TINYINT(1) NOT NULL, 
		INDEX (`member_id`)
	) ENGINE = InnoDB;",
	
	// Add foreign keys
	"ALTER TABLE `phone_groups` 
		ADD FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE;",
	
	// Create new table to link phone group and its contacts
	"CREATE TABLE `phone_groups_contacts` 
	(
		`phone_group_id` INT(11) NOT NULL, 
		`contact_id` INT(11) NOT NULL, 
		PRIMARY KEY (`phone_group_id`, `contact_id`)
	) ENGINE = InnoDB;",
	
	// Add foreign keys
	"ALTER TABLE `phone_groups_contacts` 
		ADD FOREIGN KEY (`phone_group_id`) REFERENCES `phone_groups`(`id`) ON DELETE CASCADE;",
	"ALTER TABLE `phone_groups_contacts` 
		ADD FOREIGN KEY (`contact_id`) REFERENCES `contacts`(`id`) ON DELETE CASCADE;",
	
	/*						PHONE INVOICE USERS								*/
	// Add new columns
	"ALTER TABLE `phone_invoice_users`  
		ADD `invoice_id` INT(11) NULL AFTER `transfer_id`,  
		ADD INDEX (`invoice_id`),
		ADD `contact_id` INT(11) NULL AFTER `user_id`,  
		ADD INDEX (`contact_id`),
		ADD `services_price` FLOAT NOT NULL AFTER `phone_number`,  
		ADD `services_tax` FLOAT NOT NULL AFTER `services_price`,  
		ADD `fees_price` FLOAT NOT NULL AFTER `services_tax`,  
		ADD `fees_tax` FLOAT NOT NULL AFTER `fees_price`;",
	
	// Drop user_id - using contact id instead
	"ALTER TABLE `phone_invoice_users` 
		DROP FOREIGN KEY `phone_invoice_users_ibfk_1`,
		DROP INDEX `user_id`,
		DROP `user_id`;",
	
	// Add foreign keys
	"ALTER TABLE `phone_invoice_users` 
		ADD FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE SET NULL,
		ADD FOREIGN KEY (`contact_id`) REFERENCES `contacts`(`id`) ON DELETE SET NULL;",
	
	// Use contact id instead of user id
	"UPDATE phone_invoice_users piu 
		LEFT JOIN contacts c ON c.value = SUBSTR(piu.phone_number, 4) 
		SET piu.contact_id = c.id;",
	
	// Use vat rate id instead of a numeric vat rate percents
	"ALTER TABLE `phone_invoices`  
		ADD `vat_rate_id` INT(11) NOT NULL AFTER `tax_rate`,  
		ADD INDEX (`vat_rate_id`);",
	
	"UPDATE phone_invoices pi 
		LEFT JOIN vat_rates vr ON vr.vat_rate_perc = pi.tax_rate 
		SET pi.vat_rate_id = vr.id;",
	
	"ALTER TABLE `phone_invoices` 
		DROP `tax_rate`;",
	
	"ALTER TABLE `phone_invoices` 
		ADD FOREIGN KEY (`vat_rate_id`) REFERENCES `vat_rates`(`id`) ON DELETE CASCADE;",
	
	/*						ACCESS RIGHTS									*/
	// Sequences
	"INSERT INTO `axo_sections` (`id`, `value`, `name`) SELECT MAX(`id`)+1, 'Sequences_Controller', 'Manages sequences' FROM `axo_sections`;",
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'Sequences_Controller', 'sequences', 'Sequences' FROM `axo`;",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (38, 'Sequences_Controller', 'sequences');",
	
	// Vat rates
	"INSERT INTO `axo_sections` (`id`, `value`, `name`) SELECT MAX(`id`)+1, 'Vat_rates_Controller', 'Manages VAT rates' FROM `axo_sections`;",
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'Vat_rates_Controller', 'vat_rates', 'VAT rates' FROM `axo`;",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (38, 'Vat_rates_Controller', 'vat_rates');",
	
	// Invoices
	"INSERT INTO `axo_sections` (`id`, `value`, `name`) SELECT MAX(`id`)+1, 'Invoices_Controller', 'Manages invoices' FROM `axo_sections`;",
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'Invoices_Controller', 'invoices', 'Invoices' FROM `axo`;",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (38, 'Invoices_Controller', 'invoices');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (43, 'Invoices_Controller', 'invoices');",
	
	// Vouchers
	"INSERT INTO `axo_sections` (`id`, `value`, `name`) SELECT MAX(`id`)+1, 'Vouchers_Controller', 'Manages vouchers' FROM `axo_sections`;",
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'Vouchers_Controller', 'vouchers', 'Vouchers' FROM `axo`;",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (38, 'Vouchers_Controller', 'vouchers');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (43, 'Vouchers_Controller', 'vouchers');",
	
	// Phone groups
	"INSERT INTO `axo_sections` (`id`, `value`, `name`) SELECT MAX(`id`)+1, 'Phone_groups_Controller', 'Manages Phone groups' FROM `axo_sections`;",
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'Phone_groups_Controller', 'phone_groups', 'Phone groups' FROM `axo`;",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (38, 'Phone_groups_Controller', 'phone_groups');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (43, 'Phone_groups_Controller', 'phone_groups');",
	
	// Phone invoices
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'Phone_invoices_Controller', 'invoice', 'Invoice' FROM `axo`;",	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (43, 'Phone_invoices_Controller', 'dumps');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (43, 'Phone_invoices_Controller', 'user_invoices');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (38, 'Phone_invoices_Controller', 'user_invoices');",
	
	// VoIP
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'VoIP_Controller', 'voip_forwarding', 'Voip forwarding' FROM `axo`;",	  
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'VoIP_Controller', 'voip_voicemail', 'Voip forwarding' FROM `axo`;",	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (67, 'VoIP_Controller', 'voip_forwarding');",	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (38, 'VoIP_Controller', 'voip_forwarding');",	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (44, 'VoIP_Controller', 'voip_forwarding');",	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (67, 'VoIP_Controller', 'voip_voicemail');",	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (38, 'VoIP_Controller', 'voip_voicemail');",	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (44, 'VoIP_Controller', 'voip_voicemail');"
); // end of $upgrade_sql['1.2.0~alpha6']
