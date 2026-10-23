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
 * Login logs support IPv6 addresses (up to 45 characters), strict SQL mode
 * rejects longer values than column size.
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha30'] = array
(
	"ALTER TABLE `login_logs` MODIFY `IP_address` VARCHAR(45) COLLATE utf8_czech_ci NOT NULL;",
);
