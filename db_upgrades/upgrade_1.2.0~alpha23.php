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
 * Key storage update
 * 
 * @author Jakub Juracka
 *
 */
$upgrade_sql['1.2.0~alpha23'] = array
(
    "ALTER TABLE `office_key_borrowings` DROP `name`;",
    "ALTER TABLE `office_keys` ADD `office_key_order_id` INT NULL DEFAULT NULL AFTER `name`",  
    "ALTER TABLE `office_keys` DROP INDEX `key_number`",

    "CREATE TABLE `office_key_orders` ( `id` INT NOT NULL AUTO_INCREMENT , `name` VARCHAR(255) NOT NULL , `prefix` VARCHAR(3) NOT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
    "ALTER TABLE `office_keys` ADD FOREIGN KEY (`office_key_order_id`) REFERENCES `office_key_orders`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
);
