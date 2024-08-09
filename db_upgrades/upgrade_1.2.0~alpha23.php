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
 * 
 * 
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha23'] = array
(	
	"CREATE TABLE `freenetis`.`tickets_files` ( `ticket_id` INT(11) NOT NULL , `file_id` INT(11) NOT NULL ) ENGINE = InnoDB;",
	"ALTER TABLE `tickets_files` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	"ALTER TABLE `tickets_files` ADD FOREIGN KEY (`file_id`) REFERENCES `files`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	"ALTER TABLE `freenetis`.`tickets_files` ADD INDEX `ticket_id` (`ticket_id`);",
	"ALTER TABLE `freenetis`.`tickets_files` ADD INDEX `file_id` (`file_id`);",	
	"INSERT INTO `file_categories` (`id`, `name`, `type`, `file_category_id`, `created`, `creator_id`, `edited`) VALUES (NULL, 'ticket attachments', '6', NULL, CURRENT_TIMESTAMP, NULL, NULL);",
	"INSERT INTO `file_categories_permissions` (`id`, `file_category_id`, `aro_group_id`, `edit`) VALUES (NULL, '6', '32', '1');",
); // end of $upgrade_sql['1.2.0~alpha15']
