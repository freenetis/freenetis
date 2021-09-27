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
 * Material repository update
 *
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha30'] = array
(
	"ALTER TABLE `materials` ADD `part_number` VARCHAR(255) NULL DEFAULT NULL AFTER `serial_number`;",
	"ALTER TABLE `job_report_materials` ADD `part_number` VARCHAR(255) NULL DEFAULT NULL AFTER `serial_number`;"
);
