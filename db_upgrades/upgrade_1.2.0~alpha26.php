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
 * Ticket_system upgrade
 * 
 * @author Jakub Juracka
 *
 */
$upgrade_sql['1.2.0~alpha26'] = array
(
    "ALTER TABLE `tickets` ADD `remote_identifier` VARCHAR(50) NULL DEFAULT NULL AFTER `id`;",
    // Update of ticket system foreign keys
    "ALTER TABLE `tickets` CHANGE `user_id` `user_id` INT(11) NULL COMMENT 'user id who added record';",
    "ALTER TABLE `tickets_changes` CHANGE `user_id` `user_id` INT(11) NULL;",
    "ALTER TABLE `tickets_changes` DROP FOREIGN KEY `tickets_changes_ibfk_2`;",
    "ALTER TABLE `tickets_changes` ADD CONSTRAINT `tickets_changes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_changes_details` DROP FOREIGN KEY `tickets_changes_details_ibfk_1`;",
    "ALTER TABLE `tickets_changes_details` ADD CONSTRAINT `tickets_changes_details_ibfk_1` FOREIGN KEY (`tickets_change_id`) REFERENCES `tickets_changes`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_comments` CHANGE `user_id` `user_id` INT(11) NULL;",
    "ALTER TABLE `tickets_comments` DROP FOREIGN KEY `tickets_comments_ibfk_2`;",
    "ALTER TABLE `tickets_comments` ADD CONSTRAINT `tickets_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_users` CHANGE `user_id` `user_id` INT(11) NULL;",
    "ALTER TABLE `tickets_users` DROP FOREIGN KEY `tickets_users_ibfk_1`;", 
    "ALTER TABLE `tickets_users` ADD CONSTRAINT `tickets_users_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_users` DROP FOREIGN KEY `tickets_users_ibfk_2`;",
    "ALTER TABLE `tickets_users` ADD CONSTRAINT `tickets_users_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;"
);
