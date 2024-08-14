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
 * Add speed groups
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha13'] = array
(
	"CREATE TABLE `speed_groups` (
		`id` INT(11) NOT NULL AUTO_INCREMENT ,
		`speed_group_id` INT(11) NULL DEFAULT NULL,
		`name` VARCHAR(255) NOT NULL,
		`d_ceil` BIGINT(11) NOT NULL ,
		`u_ceil` BIGINT(11) NOT NULL ,
		PRIMARY KEY (`id`),
		INDEX (`speed_group_id`)
	) ENGINE = InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",

	"ALTER TABLE `speed_groups`
	ADD CONSTRAINT `parent_speed_group`
	FOREIGN KEY (`speed_group_id`)
	REFERENCES `speed_groups`(`id`)
	ON DELETE SET NULL ON UPDATE RESTRICT;",

	"INSERT INTO axo
	SELECT MAX(id)+1, 'Speed_groups_Controller', 'speed_groups', 'Speed groups' FROM axo;",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`)
	VALUES ('38', 'Speed_groups_Controller', 'speed_groups');",

	"ALTER TABLE `subnets`
	ADD `speed_group_id` INT(11) NULL DEFAULT NULL AFTER `id`,
	ADD INDEX (`speed_group_id`),
	ADD CONSTRAINT `subnets_speed_group`
		FOREIGN KEY (`speed_group_id`)
		REFERENCES `speed_groups`(`id`)
		ON DELETE SET NULL ON UPDATE RESTRICT;",

	"ALTER TABLE `ip_addresses`
	ADD `speed_group_id` INT(11) NULL DEFAULT NULL AFTER `subnet_id`,
	ADD INDEX (`speed_group_id`),
	ADD CONSTRAINT `ip_addresses_speed_group`
		FOREIGN KEY (`speed_group_id`)
		REFERENCES `speed_groups`(`id`)
		ON DELETE SET NULL ON UPDATE RESTRICT;",

	"INSERT INTO speed_groups
	SELECT
		NULL,
		NULL,
		'" . __('Total') . "',
		REPLACE(
			REPLACE(
				REPLACE(
					REPLACE(
						download,
						'T', ''
					),
					'G', ''
				),
				'M', ''
			),
			'k', ''
		) * IF(
			download LIKE '%T', 1099511627776, 1
		) * IF(
			download LIKE '%G', 1073741824, 1
		) * IF(
			download LIKE '%M', 1048576, 1
		) * IF(
			download LIKE '%k', 1024, 1
		),
		REPLACE(
			REPLACE(
				REPLACE(
					REPLACE(
						upload,
						'T', ''
					),
					'G', ''
				),
				'M', ''
			),
			'k', ''
		) * IF(
			upload LIKE '%T', 1099511627776, 1
		) * IF(
			upload LIKE '%G', 1073741824, 1
		) * IF(
			upload LIKE '%M', 1048576, 1
		) * IF(
			upload LIKE '%k', 1024, 1
		)
	FROM
	(
		SELECT
			REPLACE(value, CONCAT(SUBSTRING_INDEX(value, '/', 1), '/'), '') AS download,
			SUBSTRING_INDEX(value, '/', 1) AS upload
		FROM config WHERE name LIKE 'qos_total_speed'
	) c;",

	"DELETE FROM config WHERE name LIKE 'qos_total_speed'",

	"UPDATE subnets s, speed_groups sg
	SET s.speed_group_id = sg.id
	WHERE s.qos = 1 AND sg.name LIKE '" . __('Total') . "'",

	"ALTER TABLE `subnets` DROP `qos`;"
);
