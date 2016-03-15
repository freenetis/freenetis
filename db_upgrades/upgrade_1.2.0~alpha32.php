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
 * Adds ADM code to address points
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha32'] = array
(
	"ALTER TABLE `address_points`
		ADD `adm_code` VARCHAR(255) NULL DEFAULT NULL AFTER `gps`;",
	
	"ALTER TABLE `address_points` ADD INDEX(`adm_code`);",
	
); // end of $upgrade_sql['1.2.0~alpha32']