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
 * Adds column for saving connection type for Czech Telecommunication Office
 *
 * @author David Raška
 */
$upgrade_sql['1.2.0~alpha24'] = array
(
	"ALTER TABLE `fees` ADD `cto_connection_type` TINYINT NULL DEFAULT NULL;",

	"ALTER TABLE `fees` ADD `speed_class_id` INT NULL,
		ADD INDEX ( `speed_class_id` );",

	"ALTER TABLE `fees` ADD FOREIGN KEY ( `speed_class_id` ) REFERENCES `speed_classes` (
		`id`
		) ON DELETE SET NULL;"
); // end of $upgrade_sql['1.2.0~alpha24']