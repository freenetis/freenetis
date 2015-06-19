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


$upgrade_sql['1.2.0~alpha10'] = array
(
	// Insert default file categories
	"INSERT INTO `file_categories` 
		(`id`, `name`, `type`, `file_category_id`, `created`, `creator_id`, `edited`) 
		VALUES 
		(NULL, 'contract scans', '4', NULL, NOW(), NULL, NULL);",
	
	"CREATE TABLE IF NOT EXISTS `contracts` (
	  `id` int(11) NOT NULL AUTO_INCREMENT,
	  `number` varchar(255) COLLATE utf8_czech_ci NOT NULL,
	  `order_number` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL,
	  PRIMARY KEY (`id`),
	  KEY `number` (`number`),
	  KEY `order_number` (`order_number`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci AUTO_INCREMENT=1 ;",
	
	"CREATE TABLE IF NOT EXISTS `contracts_files` (
	  `contract_id` int(11) NOT NULL,
	  `file_id` int(11) NOT NULL,
	  KEY `contract_id` (`contract_id`),
	  KEY `file_id` (`file_id`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `contracts_files`
		ADD FOREIGN KEY (`file_id`)
			REFERENCES `files` (`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`contract_id`)
			REFERENCES `contracts` (`id`) ON DELETE CASCADE;",
	
	"INSERT INTO axo
		SELECT MAX(id)+1, 'Contracts_Controller', 'contract', 'Contract' FROM axo",
	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		('38', 'Contracts_Controller', 'contract');",
	
	"ALTER TABLE `members`
		ADD `contract_id` INT( 11 ) NULL DEFAULT NULL AFTER `contract_nr` ,
		ADD INDEX ( `contract_id` ) ;",
	
	"INSERT INTO contracts
		SELECT NULL, contract_nr, NULL 
		FROM members m
		WHERE m.contract_nr IS NOT NULL",
	
	"UPDATE members m, contracts c
		SET m.contract_id = c.id
		WHERE m.contract_nr = c.number",
	
	"ALTER TABLE `members` DROP `contract_nr`;",
); // end of $upgrade_sql['1.2.0~alpha10']