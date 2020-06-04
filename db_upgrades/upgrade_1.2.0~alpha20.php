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
 * Alters foreign keys in order to allow member delete. Names of foreign keys is
 * not fixed (auto-creation) thus for some deployments this can cause some
 * failures.
 *
 */
$upgrade_sql['1.2.0~alpha20'] = array
(
    "ALTER TABLE `api_accounts` ADD `user_id` INT(11) NULL DEFAULT NULL AFTER `allowed_paths`;"
    // change ticket phone type
    //change duration
);
