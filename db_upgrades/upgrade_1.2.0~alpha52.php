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
 * Add support for multiple internet's fee types
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha52'] = array
(
	"UPDATE config
	SET name = 'fee_types_internet'
	WHERE name = 'fee_type_internet'",
); // end of $upgrade_sql['1.2.0~alpha52']
