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
 * Adds email message envelope
 *
 * @author Jakub Juracka
 */
$upgrade_sql['1.2.0~alpha56'] = array
(
	"ALTER TABLE `messages` ADD `include_envelope` TINYINT NULL DEFAULT NULL AFTER `email_text`;",
); // end of $upgrade_sql['1.2.0~alpha56']
