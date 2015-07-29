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
 * Adds fee_amout and speed_class_id column to members_fees
 * and aggregation to speed_classes
 *
 * @author David Raška
 */
$upgrade_sql['1.2.0~alpha22'] = array
(
	"ALTER TABLE `members_fees` ADD `fee_amount` DOUBLE NOT NULL ",

	"ALTER TABLE `speed_classes` ADD `aggregation` INT NOT NULL ",

	"ALTER TABLE `members_fees` ADD `speed_class_id` INT NULL ,
		ADD INDEX ( `speed_class_id` ) ",

	"ALTER TABLE `members_fees` ADD FOREIGN KEY ( `speed_class_id` ) REFERENCES `speed_classes` (
		`id`
		) ON DELETE SET NULL ;"

); // end of $upgrade_sql['1.2.0~alpha22']