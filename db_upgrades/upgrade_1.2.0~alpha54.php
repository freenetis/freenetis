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
 * Adds new member type - allows create pre-approved members without known info.
 *
 * @author Jakub Juracka
 */
$upgrade_sql['1.2.0~alpha54'] = array
(
	"INSERT INTO `enum_types` (`id`, `type_id`, `value`, `read_only`) VALUES (NULL, '1', 'Pre-approved member', '1');",
	"INSERT INTO `translations` (`id`, `original_term`, `translated_term`, `lang`) VALUES (NULL, 'Pre-approved member', 'Předschválený člen', 'cs');",

	"ALTER TABLE `contracts` CHANGE `end_date` `end_date` DATE NULL DEFAULT NULL;",
	"ALTER TABLE `contracts` CHANGE `start_date` `start_date` DATE NULL DEFAULT NULL;",

	"ALTER TABLE `members` CHANGE `address_point_id` `address_point_id` INT(11) NULL DEFAULT NULL, CHANGE `birth_certificate_number` `birth_certificate_number` VARCHAR(30) CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL;",
	
); // end of $upgrade_sql['1.2.0~alpha54']
