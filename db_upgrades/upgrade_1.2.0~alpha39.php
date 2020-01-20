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
 *
 *
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha39'] = array
(
    "ALTER TABLE `members_fees` ADD `due_days` INT(11) NULL DEFAULT NULL AFTER `comment`;",
	"UPDATE members_fees SET due_days = (SELECT value
	FROM config 
	WHERE name = 'automatic_invoicing_due_days')"
    
); // end of $upgrade_sql['1.2.0~alpha38']
