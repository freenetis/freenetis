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
 * Improvement of Watcher model
 * 
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha24'] = array
(
	// Create tables
	"CREATE TABLE `tickets` (
		`id` int(11) NOT NULL,
		`user_id` int(11) NOT NULL COMMENT 'user id who added record',
		`member_id` int(11) DEFAULT NULL,
		`address_point_id` int(11) DEFAULT NULL,
		`type` int(11) NOT NULL,
		`name` varchar(100) COLLATE utf8_czech_ci NOT NULL,
		`email` varchar(100) COLLATE utf8_czech_ci NOT NULL,
		`phone` int(11) NOT NULL,
		`comment` text COLLATE utf8_czech_ci NOT NULL,
		`duration` float DEFAULT NULL,
		`state` int(11) NOT NULL,
		`priority` int(11) NOT NULL,
		`planned_date` datetime DEFAULT NULL,
		`done_date` datetime DEFAULT NULL,
		`upper_limit_date` date DEFAULT NULL,
		`create_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `tickets_changes` (
		`id` int(11) NOT NULL,
		`ticket_id` int(11) NOT NULL,
		`user_id` int(11) NOT NULL,
		`create_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `tickets_changes_details` (
		`id` int(11) NOT NULL,
		`tickets_change_id` int(11) NOT NULL,
		`attribute` varchar(50) COLLATE utf8_czech_ci NOT NULL,
		`old_value` text COLLATE utf8_czech_ci NOT NULL,
		`new_value` text COLLATE utf8_czech_ci NOT NULL
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `tickets_comments` (
		`id` int(11) NOT NULL,
		`ticket_id` int(11) NOT NULL,
		`user_id` int(11) NOT NULL,
		`comment` text COLLATE utf8_czech_ci NOT NULL,
		`create_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `tickets_users` (
		`ticket_id` int(11) NOT NULL,
		`user_id` int(11) NOT NULL
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	// Keys
	
	"ALTER TABLE `tickets`
		ADD PRIMARY KEY (`id`),
		ADD KEY `user_id` (`user_id`),
		ADD KEY `address_point_id` (`address_point_id`),
		ADD KEY `tickets_ibfk_3` (`member_id`);",
	
	"ALTER TABLE `tickets_changes`
		ADD PRIMARY KEY (`id`),
		ADD KEY `tickets_changes_ibfk_1` (`ticket_id`),
		ADD KEY `tickets_changes_ibfk_2` (`user_id`);",
	
	"ALTER TABLE `tickets_changes_details`
		ADD PRIMARY KEY (`id`),
		ADD KEY `tickets_change_id` (`tickets_change_id`);",
	
	"ALTER TABLE `tickets_comments`
		ADD PRIMARY KEY (`id`),
		ADD KEY `tickets_comments_ibfk_1` (`ticket_id`),
		ADD KEY `user_id` (`user_id`);",
	
	"ALTER TABLE `tickets_users`
		ADD KEY `tickets_users_ibfk_1` (`ticket_id`),
		ADD KEY `tickets_users_ibfk_2` (`user_id`);",
	
	// Autoincrement
	
	"ALTER TABLE `tickets` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	"ALTER TABLE `tickets_changes` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	"ALTER TABLE `tickets_changes_details` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	"ALTER TABLE `tickets_comments` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT",
	
	// Foreign keys
	
	"ALTER TABLE `tickets`
		ADD CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
		ADD CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`),
		ADD CONSTRAINT `tickets_ibfk_3` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `tickets_changes`
		ADD CONSTRAINT `tickets_changes_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
		ADD CONSTRAINT `tickets_changes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;",
	
	"ALTER TABLE `tickets_changes_details`
		ADD CONSTRAINT `tickets_changes_details_ibfk_1` FOREIGN KEY (`tickets_change_id`) REFERENCES `tickets_changes` (`id`);",
	
	"ALTER TABLE `tickets_comments`
		ADD CONSTRAINT `tickets_comments_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
		ADD CONSTRAINT `tickets_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);",
	
	"ALTER TABLE `tickets_users`
		ADD CONSTRAINT `tickets_users_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `tickets_users_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;",
	
	//////////////
	
	"INSERT INTO `config` (`name`, `value`) VALUES ('ticket_system_enabled', '0');",
    "INSERT INTO `axo` (SELECT MAX(id)+1, 'Ticket_system_Controller', 'ticket', 'Ticket system' FROM axo);",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'Ticket_system_Controller', 'ticket');",
	"INSERT INTO `enum_type_names` (`id`, `type_name`) VALUES (17, 'Ticket types')",
	
	"ALTER TABLE `watchers` CHANGE `user_id` `aro_id` INT(11) NOT NULL;",
	"ALTER TABLE `watchers` ADD `aro_type` INT NOT NULL DEFAULT '1' AFTER `aro_id`;",
	"ALTER TABLE `watchers` DROP FOREIGN KEY `watchers_ibfk_1`;",

	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	(NULL, 'New ticket added', '', '<p>Právě byl v systému Freenetis vytvořen nový tiket uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Adresa:</strong> {address}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{link}</p>\n<p> </p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>', NULL, 21, 1, 0),
	(NULL, 'Ticket edited', '', '<p>Právě byl změnen tiket (<strong>{ticket_id}</strong>) v systému Freenetis uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><span style=\"text-decoration: underline;\">Nový stav tiketu:</span></p>\n<p> </p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Adresa</strong>: {address}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{ticket_anchor}</p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>\n<p> </p>\n<p><strong><span><span style=\"color: #ff0000;\">Předchozí stav</span><span>,</span></span> <span style=\"color: #339966;\">Nový stav</span>, Nezměněno</strong></p>\n<p> </p>', NULL, 22, 1, 0),
	(NULL, 'Ticket added comment', '', '<p>Právě byl přidán komentář k tiketu (<strong>{ticket_id}</strong>) v systému Freenetis uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><strong>Nový komentář:</strong></p>\n<p>{new_comment}</p>\n<p> </p>\n<hr />\n<p> </p>\n<p><span style=\"text-decoration: underline;\">Detail tiketu: </span></p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Adresa:</strong> {address}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{ticket_anchor}</p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>\n<p> </p>\n<p> </p>', NULL, 23, 1, 0),
	(NULL, 'Ticket technician notification', '', '<p>Právě Vám byl v systému Freenetis přiřazen nový tiket uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{link}</p>\n<p> </p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>', NULL, 24, 1, 0);",
	
	"CREATE TABLE `tickets_files` ( `ticket_id` INT(11) NOT NULL , `file_id` INT(11) NOT NULL ) ENGINE = InnoDB;",
	"ALTER TABLE `tickets_files` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	"ALTER TABLE `tickets_files` ADD FOREIGN KEY (`file_id`) REFERENCES `files`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	"ALTER TABLE `tickets_files` ADD INDEX `ticket_id` (`ticket_id`);",
	"ALTER TABLE `tickets_files` ADD INDEX `file_id` (`file_id`);",	
	"INSERT INTO `file_categories` (`id`, `name`, `type`, `file_category_id`, `created`, `creator_id`, `edited`) VALUES (NULL, 'ticket attachments', '6', NULL, CURRENT_TIMESTAMP, NULL, NULL);",
	"INSERT INTO `file_categories_permissions` (`id`, `file_category_id`, `aro_group_id`, `edit`) VALUES (NULL, '6', '32', '1');",
	
); // end of $upgrade_sql['1.2.0~alpha23']
