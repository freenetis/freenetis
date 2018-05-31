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
 * @author Jan Dubina
 */
$upgrade_sql['1.2.0~alpha7'] = array
(
	/*
	 * Adds inner file system and support for file attachments
	 */
	
	/*								FILES									*/
	// Create table
	"CREATE TABLE `files` 
	(
		`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, 
		`name` VARCHAR(255) NOT NULL, 
		`mime` VARCHAR(50) NOT NULL, 
		`size` BIGINT NOT NULL, 
		`hash` BINARY(20) NOT NULL, 
		`data` LONGBLOB NOT NULL, 
		`created` DATETIME NOT NULL, 
		`creator_id` INT(11) NOT NULL, 
		`edited` DATETIME NULL, 
		`file_category_id` INT(11) NULL
	) ENGINE = InnoDB;",
	
	// Add indexes
	"ALTER TABLE `files` 
		ADD INDEX `creator_id` (`creator_id`),
		ADD INDEX `category_id` (`file_category_id`);",
	
	/*							FILE CATEGORIES								*/
	// Create table
	"CREATE TABLE `file_categories` 
	(
		`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, 
		`name` VARCHAR(255) NOT NULL, 
		`type` TINYINT NOT NULL, 
		`file_category_id` INT(11) NULL, 
		`created` DATETIME NOT NULL, 
		`creator_id` INT(11) NULL, 
		`edited` DATETIME NULL
	) ENGINE = InnoDB;",
	
	// Add indexes
	"ALTER TABLE `file_categories` 
		ADD INDEX `file_category_id` (`file_category_id`),
		ADD INDEX `creator_id` (`creator_id`);",

	// Add foreign keys
	"ALTER TABLE `files` 
		ADD FOREIGN KEY (`creator_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`file_category_id`) REFERENCES `file_categories`(`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `file_categories` 
		ADD FOREIGN KEY (`file_category_id`) REFERENCES `file_categories`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`creator_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;",
	
	// Insert default file categories
	"INSERT INTO `file_categories` 
		(`id`, `name`, `type`, `file_category_id`, `created`, `creator_id`, `edited`) 
		VALUES 
		(NULL, 'email attachments', '2', NULL, NOW(), NULL, NULL),
		(NULL, 'device photos', '3', NULL, NOW(), NULL, NULL);",
	
	/*							FILES PERMISSIONS							*/
	// Create table
	"CREATE TABLE `files_permissions` 
	(
		`file_id` INT(11) NOT NULL, 
		`aro_group_id` INT(11) NOT NULL, 
		`edit` TINYINT(1) NOT NULL DEFAULT '0', 
		PRIMARY KEY (`file_id`, `aro_group_id`)
	) ENGINE = InnoDB;",
	
	// Add foreign keys
	"ALTER TABLE `files_permissions` 
		ADD FOREIGN KEY (`file_id`) REFERENCES `files`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`aro_group_id`) REFERENCES `aro_groups`(`id`) ON DELETE CASCADE;",
	
	/*						FILE CATEGORIES	PERMISSIONS						*/
	// Create table
	"CREATE TABLE `file_categories_permissions` 
	(
		`file_category_id` INT(11) NOT NULL, 
		`aro_group_id` INT(11) NOT NULL, 
		`edit` TINYINT(1) NOT NULL DEFAULT '0', 
		PRIMARY KEY (`file_category_id`, `aro_group_id`)
	) ENGINE = InnoDB;",
	
	// Add foreign keys
	"ALTER TABLE `file_categories_permissions` 
		ADD FOREIGN KEY (`file_category_id`) REFERENCES `file_categories`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`aro_group_id`) REFERENCES `aro_groups`(`id`) ON DELETE CASCADE;",
	
	/*							ACCESS RIGHTS								*/
	"INSERT INTO `axo_sections` (`id`, `value`, `name`) SELECT MAX(`id`)+1, 'Files_Controller', 'Manages files' FROM `axo_sections`;",
	"INSERT INTO `axo_sections` (`id`, `value`, `name`) SELECT MAX(`id`)+1, 'File_categories_Controller', 'Manages file categories' FROM `axo_sections`;",
	
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'Files_Controller', 'files', 'Files' FROM `axo`;",
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'File_categories_Controller', 'file_categories', 'File categories' FROM `axo`;",
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'File_categories_Controller', 'details', 'File category details' FROM `axo`;",
	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (38, 'Files_Controller', 'files');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (43, 'Files_Controller', 'files');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (38, 'File_categories_Controller', 'file_categories');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES (38, 'File_categories_Controller', 'details');",
	
	/*							EMAIL ATTACHMENTS							*/
	// Create table
	"CREATE TABLE `email_queues_attachments` 
	(
		`email_queue_id` INT(11) NOT NULL, 
		`file_id` INT(11) NOT NULL, 
		PRIMARY KEY (`email_queue_id`, `file_id`)
	) ENGINE = InnoDB;",
	
	// Add foreign keys
	"ALTER TABLE `email_queues_attachments` 
		ADD FOREIGN KEY (`email_queue_id`) REFERENCES `email_queues`(`id`) ON DELETE CASCADE,
		ADD FOREIGN KEY (`file_id`) REFERENCES `files`(`id`) ON DELETE CASCADE;"
	
); // end of $upgrade_sql['1.2.0~alpha6']