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
 * Ticket_system fix
 * 
 * @author Jakub Juracka
 *
 */
$upgrade_sql['1.2.0~alpha25'] = array
(
    "ALTER TABLE `tickets` CHANGE `planned_date` `planned_date_start` DATETIME NULL DEFAULT NULL;",
    "ALTER TABLE `tickets` ADD `planned_date_end` DATETIME NULL DEFAULT NULL AFTER `planned_date_start`;",
    "ALTER TABLE `tickets` ADD `agreed_date` DATETIME NULL DEFAULT NULL AFTER `planned_date_end`;",
    "UPDATE tickets SET planned_date_end = planned_date_start + INTERVAL 1 WEEK;",
    "ALTER TABLE `tickets` DROP `upper_limit_date`;",
    "UPDATE `tickets` SET `agreed_date` = `planned_date_start` WHERE `state` = 6;",
    "ALTER TABLE `tickets` CHANGE `planned_date_start` `planned_date_start` DATE NULL DEFAULT NULL, CHANGE `planned_date_end` `planned_date_end` DATE NULL DEFAULT NULL;"
);
