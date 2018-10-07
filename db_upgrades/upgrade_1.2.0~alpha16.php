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
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha16'] = array
(
    "ALTER TABLE `web_filters`
    ADD `group_id` INT(11) NULL DEFAULT NULL AFTER `id`,
    ADD INDEX (`group_id`);",

    "UPDATE web_filters
    SET group_id = (SELECT id FROM aro_groups WHERE name = 'All')
    WHERE priority = 100",

    "UPDATE web_filters
    SET group_id = (SELECT id FROM aro_groups WHERE name = 'Studenti')
    WHERE priority = 50",

    "UPDATE web_filters
    SET group_id = (SELECT id FROM aro_groups WHERE name = 'Učitelé')
    WHERE priority = 10",

    "ALTER TABLE `web_filters` DROP `priority`;",

    "ALTER TABLE `web_filters`
    ADD CONSTRAINT `web_filters_group_id`
    FOREIGN KEY (`group_id`)
    REFERENCES `aro_groups`(`id`)
    ON DELETE CASCADE
    ON UPDATE RESTRICT;",

    "ALTER TABLE `web_filters`
    ADD `state` INT(11) NOT NULL AFTER `site`,
    ADD INDEX (`state`);",

    "UPDATE web_filters SET state = IF(status = 1, 1, 2)",

    "ALTER TABLE `web_filters` DROP `status`;",

    "ALTER TABLE `access_logs` DROP `device_name`;",

    "CREATE TABLE `connections` (
      `id` int(11) NOT NULL,
      `member_id` int(11) DEFAULT NULL,
      `source_ip_address` varchar(50) COLLATE utf8_czech_ci NOT NULL,
      `destination_ip_address` varchar(50) COLLATE utf8_czech_ci NOT NULL,
      `upload` int(11) NOT NULL,
      `download` int(11) NOT NULL,
      `protocol` int(11) NOT NULL,
      `source_port` int(11) NOT NULL,
      `destination_port` int(11) NOT NULL,
      `start_datetime` datetime NOT NULL,
      `end_datetime` datetime NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8
    PARTITION BY RANGE COLUMNS (`end_datetime`)
    (
        PARTITION p".date('Ymd')." VALUES LESS THAN ('".date("Y-m-d", strtotime('+1 day'))."') ENGINE=InnoDB,
        PARTITION p".date("Ymd", strtotime('+1 day'))." VALUES LESS THAN ('".date("Y-m-d", strtotime('+2 days'))."') ENGINE=InnoDB
    );",

    "ALTER TABLE `connections`
      ADD PRIMARY KEY (`id`, `end_datetime`),
      ADD KEY `member_id` (`member_id`),
      ADD KEY `source_ip_address` (`source_ip_address`),
      ADD KEY `destination_ip_address` (`destination_ip_address`),
      ADD KEY `upload` (`upload`),
      ADD KEY `download` (`download`),
      ADD KEY `protocol` (`protocol`),
      ADD KEY `source_port` (`source_port`),
      ADD KEY `destination_port` (`destination_port`),
      ADD KEY `start_datetime` (`start_datetime`),
      ADD KEY `end_datetime` (`end_datetime`);",

    "ALTER TABLE `connections`
      MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",

      "INSERT INTO axo
      SELECT MAX(id)+1, 'Connections_Controller', 'connection', 'Connection' FROM `axo`",

    "INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`)
    VALUES ('38', 'Connections_Controller', 'connection');",
); // end of $upgrade_sql['1.2.0~alpha16']
