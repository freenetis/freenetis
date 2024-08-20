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
 * Add order number to members
 * 
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha22'] = array
(
	"ALTER TABLE `members`
		ADD `sequence_id` INT(11) NULL DEFAULT NULL AFTER `user_id`,
		ADD `sequence_number` VARCHAR(255) NULL DEFAULT NULL AFTER `sequence_id`,
		ADD INDEX (`sequence_id`),
		ADD UNIQUE (`sequence_number`),
		ADD CONSTRAINT `member_sequence`
			FOREIGN KEY (`sequence_id`)
			REFERENCES `sequences`(`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
); // end of $upgrade_sql['1.2.0~alpha22']
