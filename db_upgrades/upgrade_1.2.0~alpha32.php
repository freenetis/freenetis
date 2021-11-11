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
 * Email queues update - added support for IMAP library
 *
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha32'] = array
(
	"ALTER TABLE `email_queues` ADD `message_id` TEXT NULL DEFAULT NULL AFTER `id`;",
	"ALTER TABLE `email_queues` ADD `create_date` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `access_time`;",
	"ALTER TABLE `email_queues` ADD `from_name` VARCHAR(255) NULL DEFAULT NULL AFTER `from`;",
	"ALTER TABLE `email_queues` ADD `to_name` VARCHAR(255) NULL DEFAULT NULL AFTER `to`;",
	"ALTER TABLE `email_queues` ADD `prev_email_queue_id` INT NULL DEFAULT NULL COMMENT 'Internal link between messages' AFTER `message_id`;",
	"ALTER TABLE `email_queues` ADD FOREIGN KEY (`prev_email_queue_id`) REFERENCES `email_queues`(`id`) ON DELETE SET NULL ON UPDATE SET NULL;",
	"ALTER TABLE `email_queues` ADD `body_plain_text` TEXT NULL DEFAULT NULL AFTER `body`;",
	"ALTER TABLE `tickets` ADD `email_queue_id` INT NULL DEFAULT NULL AFTER `address_point_id`;",
	"ALTER TABLE `tickets` ADD FOREIGN KEY (`email_queue_id`) REFERENCES `email_queues`(`id`) ON DELETE SET NULL ON UPDATE SET NULL;",
	'ALTER TABLE `files` CHANGE `creator_id` `creator_id` INT(11) NULL DEFAULT NULL;',
	"ALTER TABLE `files` ADD `email_queue_id` INT NULL DEFAULT NULL AFTER `file_category_id`;",
	"ALTER TABLE `files` ADD FOREIGN KEY (`email_queue_id`) REFERENCES `email_queues`(`id`) ON DELETE SET NULL ON UPDATE SET NULL;",
);
