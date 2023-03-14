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
 * Add state for fee
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha49'] = array
(
	"ALTER TABLE `fees`
	ADD `enabled` INT(11) NOT NULL DEFAULT '1' AFTER `id`,
	ADD INDEX (`enabled`); ",
); // end of $upgrade_sql['1.2.0~alpha49']
