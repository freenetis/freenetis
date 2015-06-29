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
 * Added account assignment and order support to phone groups.
 * 
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha16'] = array
(
	"ALTER TABLE `phone_groups`
		ADD `account_assignment_id` INT(11) NULL DEFAULT NULL,
		ADD `order_id` INT(11) NULL DEFAULT NULL;",
	
	"ALTER TABLE `phone_groups`
		ADD INDEX (`account_assignment_id`),
		ADD INDEX (`order_id`);",
	
); // end of $upgrade_sql['1.2.0~alpha16']