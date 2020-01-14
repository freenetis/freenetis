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
$upgrade_sql['1.2.0~alpha38'] = array
(
        "CREATE TABLE `members_messages` (
            `id` int(11) NOT NULL,
            `member_id` int(11) NOT NULL,
            `type` int(11) NOT NULL,
            `email_text` text COLLATE utf8_czech_ci,
            `emails` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL,
            `sms_text` text COLLATE utf8_czech_ci,
            `phones` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL,
            `create_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
          ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;"
    
); // end of $upgrade_sql['1.2.0~alpha38']
