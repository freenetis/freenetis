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
 * Contact validations
 *
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha47'] = array
(
	"ALTER TABLE `users_contacts` ADD `verified` TINYINT NULL DEFAULT NULL AFTER `mail_redirection`;",
	"ALTER TABLE `contracts` ADD `data` TEXT CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL AFTER `comment`;",
	"ALTER TABLE `contracts` ADD `signed` TINYINT NULL DEFAULT NULL AFTER `type`;"
); // end of $upgrade_sql['1.2.0~alpha47']
