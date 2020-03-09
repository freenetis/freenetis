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
$upgrade_sql['1.2.0~alpha46'] = array
(
	"ALTER TABLE `email_queues` CHANGE `access_time` `send_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP;",
	"ALTER TABLE `email_queues` ADD `read_time` TIMESTAMP NULL DEFAULT NULL AFTER `send_time`;"
); // end of $upgrade_sql['1.2.0~alpha46']
