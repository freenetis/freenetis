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
 * Add default time-limited discount to fees
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha64'] = array
(
	"ALTER TABLE `fees`
		ADD `default_discount_amount` DOUBLE NULL DEFAULT NULL AFTER `default_amount`,
		ADD `default_discount_end_date` DATE NULL DEFAULT NULL AFTER `default_discount_amount`,
		ADD `default_discount_months` INT(11) UNSIGNED NULL DEFAULT NULL AFTER `default_discount_end_date`;",
); // end of $upgrade_sql['1.2.0~alpha64']
