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
 * Removes columns from monitor_host table, adds indexes on columns in same table
 * 
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha15'] = array
(
	"ALTER TABLE `monitor_hosts` CHANGE `last_attempt_date` `last_attempt_date` DATETIME on update CURRENT_TIMESTAMP NOT NULL;",
	"ALTER TABLE `monitor_hosts` CHANGE `last_attempt_date` `last_attempt_date` DATETIME on update CURRENT_TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;",
	"ALTER TABLE `monitor_hosts` 
		DROP `latency_current`, 
		DROP `latency_min`,
		DROP `latency_max`, 
		DROP `latency_avg`, 
		DROP `polls_total`, 
		DROP `polls_failed`, 
		DROP `availability`, 
		DROP `priority`;",
	"ALTER TABLE `monitor_hosts` ADD INDEX(`state`);",
	"ALTER TABLE `monitor_hosts` ADD INDEX(`state_changed`);"
);
