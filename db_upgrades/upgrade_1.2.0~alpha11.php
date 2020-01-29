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
 * Added ticket system
 * 
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha11'] = array
(
	"INSERT INTO `config` (`name`, `value`) VALUES ('ticket_system_enabled', '0');",
    "INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) VALUES (SELECT MAX(id)+1 FROM axo, 'Ticket_system_Controller', 'ticket', 'Ticket system');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'Ticket_system_Controller', 'ticket');",
	"INSERT INTO `enum_type_names` (`id`, `type_name`) VALUES (NULL, 'Ticket types')",
	
); // end of $upgrade_sql['1.2.0~alpha11']