<?php

use function PHPSTORM_META\map;

defined('SYSPATH') or die('No direct script access.');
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
 * Added network map
 *
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha28'] = array
(
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) VALUES ('264', 'Network_map_Controller', 'network_map', 'Network map');",
);
