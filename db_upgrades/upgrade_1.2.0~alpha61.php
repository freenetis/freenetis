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
 * Add new IPTV settings, add VAT rate type to fees
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha61'] = array
(
	"INSERT INTO axo
	SELECT MAX(id)+1, 'Settings_Controller', 'iptv_settings', 'IPTV' FROM `axo`;",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'Settings_Controller', 'iptv_settings');",

	"ALTER TABLE `fees` ADD `vat_rate_type` INT(11) NULL DEFAULT NULL AFTER `type_id`, ADD INDEX (`vat_rate_type`); ",

	"UPDATE fees SET vat_rate_type = 3;",

	"ALTER TABLE `fees` CHANGE `vat_rate_type` `vat_rate_type` INT(11) NOT NULL;",
); // end of $upgrade_sql['1.2.0~alpha61']
