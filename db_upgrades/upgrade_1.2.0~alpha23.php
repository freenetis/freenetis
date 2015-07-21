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
 * Add contract templates for exporting contracts
 *
 * @author David Raška
 */
$upgrade_sql['1.2.0~alpha23'] = array
(
"CREATE TABLE `contract_templates` (
		`id` INT NOT NULL AUTO_INCREMENT,
		`name` VARCHAR( 255 ) NOT NULL ,
		`template` TEXT NOT NULL ,
		PRIMARY KEY ( `id` )
	) ENGINE = InnoDB;",

	"INSERT INTO `axo_sections` (`id`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Contract_templates_Controller', 'Manages contract templates' FROM `axo_sections`;",

	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Contract_templates_Controller', 'contract_template', 'Contract template' FROM `axo`;",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		(38, 'Contract_templates_Controller', 'contract_template');"

); // end of $upgrade_sql['1.2.0~alpha23']