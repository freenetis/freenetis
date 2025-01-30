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
 * Adds email message envelope
 *
 * @author Jakub Juracka
 */
$upgrade_sql['1.2.0~alpha57'] = array
(
	"ALTER TABLE `invoices` ADD `hash` VARCHAR(50) NULL DEFAULT NULL AFTER `notification_count`;",
); // end of $upgrade_sql['1.2.0~alpha57']
