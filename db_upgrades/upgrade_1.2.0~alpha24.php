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
 * Autobackup
 * 
 * @author Jakub Juracka
 *
 */
$upgrade_sql['1.2.0~alpha24'] = array
(
    "ALTER TABLE `device_templates` ADD `autobackup_type` SMALLINT NULL DEFAULT NULL AFTER `default`;",
    "ALTER TABLE `devices` ADD `autobackup_type` SMALLINT NULL DEFAULT NULL AFTER `comment`;",
    "ALTER TABLE `devices` ADD `autobackup_state` SMALLINT NULL DEFAULT NULL AFTER `autobackup_type`;",
    
);
