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
 * Added ticket system
 * 
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha11'] = array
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
	
); // end of $upgrade_sql['1.2.0~alpha11']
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
 * Delete of voip and voip sips and all uses of these functions
 *
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha11'] = array
(
	/* Drop VoIP tables */
	"DROP TABLE IF EXISTS voip_sips;",
	"DROP TABLE IF EXISTS voip_voicemail_users;",
	/* VoIP config fields */
	"DELETE FROM config WHERE name LIKE 'voip_%';",
	/* Drop member table VoIP columns */
	"ALTER TABLE members DROP voip_billing_limit, DROP voip_billing_type;",
	/* Delete AXO and all related access rights */
	"DELETE FROM axo WHERE section_value = 'VoIP_Controller';",
	"DELETE FROM axo_map WHERE section_value = 'VoIP_Controller';",
	"DELETE FROM axo_sections WHERE value = 'VoIP_Controller';",
);
>>>>>>> develop
