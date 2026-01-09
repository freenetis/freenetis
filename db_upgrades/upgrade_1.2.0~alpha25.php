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
 * Allows administrator to add invalid address points
 *
 * @author David Raška <jeffraska@gmail.com>
 */
$upgrade_sql['1.2.0~alpha25'] = array
(
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Address_points_Controller', 'invalid_address_point', 'Invalid address points' FROM `axo`;",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		(38, 'Address_points_Controller', 'invalid_address_point');"

); // end of $upgrade_sql['1.2.0~alpha24']
