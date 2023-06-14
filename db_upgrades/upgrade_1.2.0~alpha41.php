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
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha41'] = array
(
    "ALTER TABLE `contracts` ADD `remote_access_hash` VARCHAR(40) NULL DEFAULT NULL AFTER `auto_switch_to_indefinite`;",   
    "ALTER TABLE `contracts` ADD `comment` VARCHAR(150) NULL DEFAULT NULL AFTER `remote_access_hash`;"
); // end of $upgrade_sql['1.2.0~alpha41']
