<<<<<<< HEAD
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
 * Creattion of tables for files, file categories, address points photos relation table, foreign keys between tables.
 * 
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha14'] = array
(
	"INSERT INTO `file_categories_permissions` (`id`, `file_category_id`, `aro_group_id`, `edit`) VALUES (NULL, '5', '32', '');",
	
	"UPDATE `file_categories_permissions` SET `edit` = '1' WHERE `file_categories_permissions`.`id` = 5;",

	"ALTER TABLE `freenetis`.`files` ADD UNIQUE (`path`);"	
	
); // end of $upgrade_sql['1.2.0~alpha14']
||||||| db251589
=======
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
 * Add gain and azimuth for wireless ifaces
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha14'] = array
(
	"ALTER TABLE `ifaces`
	ADD `wireless_antenna_gain` INT(11) NULL DEFAULT NULL AFTER `wireless_antenna`,
	ADD `wireless_antenna_azimuth` INT(11) NULL DEFAULT NULL AFTER `wireless_antenna_gain`;"
);
>>>>>>> develop
