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
 * Ticket system improvement
 *
 */
$upgrade_sql['1.2.0~alpha21'] = array
(
    'ALTER TABLE `tickets` CHANGE `phone` `phone` VARCHAR(20) NULL DEFAULT NULL, CHANGE `duration` `duration` VARCHAR(10) NULL DEFAULT NULL;'
);
