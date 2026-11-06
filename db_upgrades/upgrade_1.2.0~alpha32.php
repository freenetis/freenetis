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
 * Body of e-mail may be longer than 64 kB, e.g. report of automatic activation
 * of notification messages lists all affected members.
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha32'] = array
(
	"ALTER TABLE `email_queues` MODIFY `body` MEDIUMTEXT COLLATE utf8_czech_ci NOT NULL",
);
