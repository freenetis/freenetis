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
$upgrade_sql['1.2.0~alpha13'] = array
	(
	"CREATE TABLE `files` 
		(
		`id` int(11) NOT NULL,
		`name` varchar(255) COLLATE utf8_czech_ci NOT NULL,
		`comment` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL,
		`file_id` int(11) DEFAULT NULL,
		`mime` varchar(50) COLLATE utf8_czech_ci NOT NULL,
		`size` bigint(20) NOT NULL,
		`hash` binary(20) NOT NULL,
		`path` varchar(255) COLLATE utf8_czech_ci NOT NULL,
		`created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`creator_id` int(11) NOT NULL,
		`edited` datetime DEFAULT NULL,
		`file_category_id` int(11) DEFAULT NULL
		) 
		ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `files_permissions` (
		`id` int(11) NOT NULL,
		`file_id` int(11) NOT NULL,
		`aro_group_id` int(11) NOT NULL,
		`edit` tinyint(1) NOT NULL DEFAULT '0'
		)
		ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `file_categories` (
		`id` int(11) NOT NULL,
		`name` varchar(255) COLLATE utf8_czech_ci NOT NULL,
		`type` tinyint(4) NOT NULL,
		`file_category_id` int(11) DEFAULT NULL,
		`created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`creator_id` int(11) DEFAULT NULL,
		`edited` datetime DEFAULT NULL
		) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `file_categories_permissions` (
		`id` int(11) NOT NULL,
		`file_category_id` int(11) NOT NULL,
		`aro_group_id` int(11) NOT NULL,
		`edit` tinyint(1) NOT NULL
		) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `address_points_files` (
		`address_point_id` int(11) NOT NULL,
		`file_id` int(11) NOT NULL
		) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `file_categories`
		ADD PRIMARY KEY (`id`),
		ADD KEY `file_category_id` (`file_category_id`),
		ADD KEY `creator_id` (`creator_id`) USING BTREE;",
	
	"ALTER TABLE `files`
		ADD PRIMARY KEY (`id`),
		ADD KEY `creator_id` (`creator_id`),
		ADD KEY `file_category_id` (`file_category_id`);",
	
	"ALTER TABLE `files_permissions`
		ADD PRIMARY KEY (`id`),
		ADD KEY `aro_group_id` (`aro_group_id`),
		ADD KEY `file_id` (`file_id`);",
	
	"ALTER TABLE `file_categories_permissions`
		ADD PRIMARY KEY (`id`),
		ADD KEY `aro_group_id` (`aro_group_id`),
		ADD KEY `file_category_id` (`file_category_id`);",
	
	"ALTER TABLE `address_points_files`
		ADD KEY `file_id` (`file_id`),
		ADD KEY `address_point_id` (`address_point_id`) USING BTREE;",
	
	"ALTER TABLE `files`
		MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	
	"ALTER TABLE `files_permissions`
		MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	
	"ALTER TABLE `file_categories`
		MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	
	"ALTER TABLE `file_categories_permissions`
		MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	
	"ALTER TABLE `file_categories`
		ADD CONSTRAINT `file_categories_ibfk_1` FOREIGN KEY (`file_category_id`) REFERENCES `file_categories` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `file_categories_ibfk_2` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `files_permissions`
		ADD CONSTRAINT `files_permissions_ibfk_1` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `files_permissions_ibfk_2` FOREIGN KEY (`aro_group_id`) REFERENCES `aro_groups` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `files`
		ADD CONSTRAINT `files_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `files_ibfk_2` FOREIGN KEY (`file_category_id`) REFERENCES `file_categories` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `file_categories_permissions`
		ADD CONSTRAINT `file_categories_permissions_ibfk_1` FOREIGN KEY (`aro_group_id`) REFERENCES `aro_groups` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `file_categories_permissions_ibfk_2` FOREIGN KEY (`file_category_id`) REFERENCES `file_categories` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `address_points_files`
		ADD CONSTRAINT `address_points_files_ibfk_1` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `address_points_files_ibfk_2` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`) ON DELETE CASCADE;",

	"ALTER TABLE `files` ADD FOREIGN KEY (`file_id`) REFERENCES `files`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",

	"INSERT INTO file_categories VALUES	(1, 'email attachments', 1, NULL, DEFAULT, NULL, NULL),
														(2, 'device photos', 2, NULL, DEFAULT, NULL, NULL),
														(3, 'contracts scan', 3, NULL, DEFAULT, NULL, NULL),
														(4, 'contracts', 4, NULL, DEFAULT, NULL, NULL)",
	
	"INSERT INTO file_categories_permissions (file_category_id, aro_group_id, edit) VALUES (1,32,1),(2,32,1),(3,32,1),(4,32,1)",
	
	"INSERT INTO `file_categories` (`id`, `name`, `type`, `file_category_id`, `created`, `creator_id`, `edited`) VALUES (5, 'image thumbnails', '5', NULL, CURRENT_TIMESTAMP, NULL, NULL);",

	"INSERT INTO `file_categories_permissions` (`id`, `file_category_id`, `aro_group_id`, `edit`) VALUES (NULL, '5', '32', '');",
	
	"UPDATE `file_categories_permissions` SET `edit` = '1' WHERE `file_categories_permissions`.`id` = 5;",
	
); // end of $upgrade_sql['1.2.0~alpha13']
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
 * Removes columns from monitor_host table, adds indexes on columns in same table
 * 
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha13'] = array
(
	"ALTER TABLE `monitor_hosts` CHANGE `last_attempt_date` `last_attempt_date` DATETIME on update CURRENT_TIMESTAMP NOT NULL;",
	"ALTER TABLE `monitor_hosts` CHANGE `last_attempt_date` `last_attempt_date` DATETIME on update CURRENT_TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;",
	"ALTER TABLE `monitor_hosts` 
		DROP `latency_current`, 
		DROP `latency_min`,
		DROP `latency_max`, 
		DROP `latency_avg`, 
		DROP `polls_total`, 
		DROP `polls_failed`, 
		DROP `availability`, 
		DROP `priority`;",
	"ALTER TABLE `monitor_hosts` ADD INDEX(`state`);",
	"ALTER TABLE `monitor_hosts` ADD INDEX(`state_changed`);"
);
>>>>>>> develop
