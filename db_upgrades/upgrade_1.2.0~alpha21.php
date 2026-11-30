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
 * Move speed class from member to IP address
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha21'] = array
(
	"ALTER TABLE `ip_addresses`
	ADD `speed_class_id` INT(11) NULL DEFAULT NULL AFTER `subnet_id`, 
	ADD INDEX (`speed_class_id`);",

	"ALTER TABLE `ip_addresses`
	ADD FOREIGN KEY (`speed_class_id`)
	REFERENCES `speed_classes`(`id`)
	ON DELETE SET NULL ON UPDATE RESTRICT;",

	"UPDATE ip_addresses ip, ifaces i, devices d, users u, members m
	SET ip.speed_class_id = m.speed_class_id
	WHERE ip.iface_id = i.id AND i.device_id = d.id AND d.user_id = u.id AND u.member_id = m.id;",

	"UPDATE ip_addresses ip, members m
	SET ip.speed_class_id = m.speed_class_id
	WHERE ip.member_id = m.id;",

	"ALTER TABLE `subnets`
	ADD `regular_member_speed_class_id` INT(11) NULL DEFAULT NULL AFTER `id`,
	ADD `applicant_speed_class_id` INT(11) NULL DEFAULT NULL AFTER `regular_member_speed_class_id`,
	ADD INDEX (`regular_member_speed_class_id`),
	ADD INDEX (`applicant_speed_class_id`); ",

	"ALTER TABLE `subnets`
	ADD FOREIGN KEY (`regular_member_speed_class_id`)
	REFERENCES `speed_classes`(`id`)
	ON DELETE SET NULL ON UPDATE RESTRICT,
	ADD FOREIGN KEY (`applicant_speed_class_id`)
	REFERENCES `speed_classes`(`id`)
	ON DELETE SET NULL ON UPDATE RESTRICT;",

	"UPDATE subnets s, speed_classes sc
	SET s.regular_member_speed_class_id = sc.id
	WHERE sc.regular_member_default = 1 AND s.qos = 1;",

	"UPDATE subnets s, speed_classes sc
	SET s.applicant_speed_class_id = sc.id
	WHERE sc.applicant_default = 1 AND s.qos = 1;",

	// The FK constraint's actual auto-generated name (e.g. `members_ibfk_3`) does not
	// match the `speed_class_id_fk` index name added above, which only names the index,
	// not the constraint - so it must be looked up dynamically before being dropped.
	"SET @speed_class_id_fk_name = (SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
	WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'members'
	AND COLUMN_NAME = 'speed_class_id' AND REFERENCED_TABLE_NAME = 'speed_classes' LIMIT 1);",

	"SET @speed_class_id_fk_drop_sql = CONCAT('ALTER TABLE members DROP FOREIGN KEY `', @speed_class_id_fk_name, '`');",

	"PREPARE speed_class_id_fk_drop_stmt FROM @speed_class_id_fk_drop_sql;",

	"EXECUTE speed_class_id_fk_drop_stmt;",

	"DEALLOCATE PREPARE speed_class_id_fk_drop_stmt;",

	"ALTER TABLE members
	DROP `speed_class_id`;",

	"INSERT INTO config
	SELECT 'default_regular_member_speed_class', sc.id
	FROM speed_classes sc
	WHERE sc.regular_member_default = 1;",

	"INSERT INTO config
	SELECT 'default_applicant_speed_class', sc.id
	FROM speed_classes sc
	WHERE sc.applicant_default = 1;",

	"ALTER TABLE `speed_classes`
	DROP `regular_member_default`,
	DROP `applicant_default`;"
);
