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
 * Add time-limited discount to members fees
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha62'] = array
(
	"ALTER TABLE `members_fees`
		ADD `discount_amount` DOUBLE NULL DEFAULT NULL AFTER `amount`,
		ADD `discount_end_date` DATE NULL DEFAULT NULL AFTER `discount_amount`;",
); // end of $upgrade_sql['1.2.0~alpha62']
