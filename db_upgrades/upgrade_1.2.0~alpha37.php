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
 * @author Jakub Juracka
 */
$upgrade_sql['1.2.0~alpha37'] = array
(
        "UPDATE `translations` SET `translated_term` = 'Žadatel o členství' WHERE `translations`.`original_term` LIKE 'Applicant';",
        "INSERT INTO `translations` VALUES (DEFAULT, 'Waiting for membership', 'Čekatel na členství', 'cs')",
        "ALTER TABLE `members` CHANGE `order_number` `order_number` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_czech_ci NULL;",
        
        
    
); // end of $upgrade_sql['1.2.0~alpha37']
