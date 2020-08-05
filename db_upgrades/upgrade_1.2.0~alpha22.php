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
 * Adds keys storage
 * 
 * @author Jakub Juracka
 *
 */
$upgrade_sql['1.2.0~alpha22'] = array
(
    // Access rights
    "INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) VALUES ('262', 'Office_Controller', 'keys', 'Office keys');",
    "INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) VALUES ('263', 'Settings_Controller', 'office_settings', 'Office');",
    "INSERT INTO `acl` (`id`, `note`) VALUES (DEFAULT, 'Administrátoři a technici mohou spravovat úložiště fyzických klíčů v kanceláři')",
    "INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) SELECT id, 'Office_Controller', 'keys' FROM acl WHERE note LIKE 'Administrátoři a technici mohou spravovat úložiště fyzických klíčů v kanceláři';",
    "INSERT INTO `aro_groups_map` (`acl_id`, `group_id`) SELECT id, '32' FROM acl WHERE note LIKE 'Administrátoři a technici mohou spravovat úložiště fyzických klíčů v kanceláři';",
    "INSERT INTO `aro_groups_map` (`acl_id`, `group_id`) SELECT id, '43' FROM acl WHERE note LIKE 'Administrátoři a technici mohou spravovat úložiště fyzických klíčů v kanceláři';",
    "INSERT INTO `aco_map` (`acl_id`, `value`) SELECT id, 'view_all' FROM acl WHERE note LIKE 'Administrátoři a technici mohou spravovat úložiště fyzických klíčů v kanceláři';",
    "INSERT INTO `aco_map` (`acl_id`, `value`) SELECT id, 'new_all' FROM acl WHERE note LIKE 'Administrátoři a technici mohou spravovat úložiště fyzických klíčů v kanceláři';",
    "INSERT INTO `aco_map` (`acl_id`, `value`) SELECT id, 'edit_all' FROM acl WHERE note LIKE 'Administrátoři a technici mohou spravovat úložiště fyzických klíčů v kanceláři';",
    "INSERT INTO `aco_map` (`acl_id`, `value`) SELECT id, 'delete_all' FROM acl WHERE note LIKE 'Administrátoři a technici mohou spravovat úložiště fyzických klíčů v kanceláři';",
    "INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'Settings_Controller', 'office_settings');",
    
    // Tables
    "CREATE TABLE `office_keys` (
        `id` int(11) NOT NULL,
        `name` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL,
        `address_point_id` int(11) DEFAULT NULL,
        `office_key_borrowing_id` int(11) DEFAULT NULL,
        `note` text COLLATE utf8_czech_ci,
        `key_number` int(11) NOT NULL,
        `user_id` int(11) DEFAULT NULL,
        `datetime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",

    "CREATE TABLE `office_key_borrowings` (
        `id` int(11) NOT NULL,
        `key_id` int(11) DEFAULT NULL,
        `user_id` int(11) NOT NULL COMMENT 'author',
        `name` varchar(255) COLLATE utf8_czech_ci NOT NULL,
        `note` text COLLATE utf8_czech_ci NOT NULL,
        `borrow_datetime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `return_datetime` datetime DEFAULT NULL
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
    
    "ALTER TABLE `office_keys`
    ADD PRIMARY KEY (`id`),
    ADD UNIQUE KEY `key_number` (`key_number`),
    ADD UNIQUE KEY `name` (`name`),
    ADD KEY `address_point_id` (`address_point_id`),
    ADD KEY `user_id` (`user_id`),
    ADD KEY `office_keys_ibfk_2` (`office_key_borrowing_id`);",

    "ALTER TABLE `office_key_borrowings`
    ADD PRIMARY KEY (`id`),
    ADD KEY `user_id` (`user_id`),
    ADD KEY `office_key_borrowings_ibfk_1` (`key_id`);",

    "ALTER TABLE `office_keys` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
    "ALTER TABLE `office_key_borrowings` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",

    "ALTER TABLE `office_keys`
    ADD CONSTRAINT `office_keys_ibfk_1` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`),
    ADD CONSTRAINT `office_keys_ibfk_2` FOREIGN KEY (`office_key_borrowing_id`) REFERENCES `office_key_borrowings` (`id`) ON DELETE SET NULL,
    ADD CONSTRAINT `office_keys_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);",

    "ALTER TABLE `office_key_borrowings`
    ADD CONSTRAINT `office_key_borrowings_ibfk_1` FOREIGN KEY (`key_id`) REFERENCES `office_keys` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `office_key_borrowings_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);"
);
