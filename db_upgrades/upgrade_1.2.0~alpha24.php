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
 * Added column for phone group in members fees
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha24'] = array
(
	"ALTER TABLE `members_fees`
		ADD `phone_group_id` INT(11) NULL DEFAULT NULL AFTER `order_id`;",
	
	"ALTER TABLE `members_fees`
		ADD INDEX (`phone_group_id`);",
	
	"ALTER TABLE `members_fees`
		ADD FOREIGN KEY (`phone_group_id`)
		REFERENCES `phone_groups` (`id`)
		ON DELETE CASCADE ON UPDATE RESTRICT;",
); // end of $upgrade_sql['1.2.0~alpha24']