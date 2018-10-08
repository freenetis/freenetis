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
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha17'] = array
(
    "ALTER TABLE `connections`
    CHANGE `upload` `transmitted` INT(11) NOT NULL,
    CHANGE `download` `received` INT(11) NOT NULL;",

    "UPDATE config
    SET name = 'ulogd_traffic_min'
    WHERE name LIKE 'ulogd_bytes_min'",
); // end of $upgrade_sql['1.2.0~alpha17']
