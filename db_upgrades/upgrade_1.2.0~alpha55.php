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
 * Adds address point assignment to contract
 *
 * @author Jakub Juracka
 */
$upgrade_sql['1.2.0~alpha55'] = array
(
	"ALTER TABLE `contracts` ADD `address_point_id` INT NULL DEFAULT NULL AFTER `contract_id`;",
	"ALTER TABLE `contracts` ADD FOREIGN KEY (`address_point_id`) REFERENCES `address_points`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;"
); // end of $upgrade_sql['1.2.0~alpha55']
