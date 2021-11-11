<?php

use function PHPSTORM_META\map;

defined('SYSPATH') or die('No direct script access.');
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
 * Work report improvement
 *
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha33'] = array
(
	"ALTER TABLE `job_reports` ADD `state` TINYINT NULL DEFAULT NULL AFTER `type`;",
	"UPDATE job_reports SET state = 1 WHERE ticket_id IS NOT NULL"
);
