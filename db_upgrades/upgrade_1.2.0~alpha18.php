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
 * Contacts fix
 * 
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha18'] = array
(
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'Address_points_contacts_Controller', 'comments');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'User_contacts_Controller', 'comments');",
);
