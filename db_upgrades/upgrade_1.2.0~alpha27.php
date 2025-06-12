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
 * @author Jakub Juracka, Michal Kliment
 */
$upgrade_sql['1.2.0~alpha27'] = array
(
    "CREATE TABLE `keys` (
        `id` int(11) NOT NULL,
        `name` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL,
        `sequence_id` INT(11) NOT NULL,
        `address_point_id` int(11) DEFAULT NULL,
        `sequence_number` varchar(255) COLLATE utf8_czech_ci NOT NULL,
        `note` text COLLATE utf8_czech_ci,
        `user_id` int(11) DEFAULT NULL,
        `datetime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",

    "CREATE TABLE `key_borrowings` (
        `id` int(11) NOT NULL,
        `key_id` int(11) DEFAULT NULL,
        `user_id` int(11) NOT NULL COMMENT 'author',
        `note` text COLLATE utf8_czech_ci NOT NULL,
        `borrow_datetime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `return_datetime` datetime DEFAULT NULL
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
    
    "ALTER TABLE `keys`
    ADD PRIMARY KEY (`id`),
    ADD UNIQUE KEY `name` (`name`),
    ADD KEY `sequence_number` (`sequence_number`),
    ADD KEY `sequence_id` (`sequence_id`),
    ADD KEY `address_point_id` (`address_point_id`),
    ADD KEY `user_id` (`user_id`);",

    "ALTER TABLE `key_borrowings`
    ADD PRIMARY KEY (`id`),
    ADD KEY `user_id` (`user_id`),
    ADD KEY `key_id` (`key_id`);",

    "ALTER TABLE `keys` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
    "ALTER TABLE `key_borrowings` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",

    "ALTER TABLE `keys`
    ADD CONSTRAINT `keys_address_point` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`),
    ADD CONSTRAINT `keys_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);",

    "ALTER TABLE `key_borrowings`
    ADD CONSTRAINT `key_borrowing_key` FOREIGN KEY (`key_id`) REFERENCES `keys` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `key_borrowings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);",

    "INSERT INTO axo
    SELECT MAX(id)+1, 'Keys_Controller', 'keys', 'Keys' FROM axo;",

    "INSERT INTO axo
    SELECT MAX(id)+1, 'Settings_Controller', 'keys_settings', 'Keys' FROM axo;",

    "INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
    ('38', 'Keys_Controller', 'keys'),
    ('38', 'Settings_Controller', 'keys_settings');",
);
