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
 * Add fee groups
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha59'] = array
(
	"CREATE TABLE `cto_connection_types` (
		`id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
		`enabled` BOOLEAN NOT NULL DEFAULT TRUE,
		`name` varchar(255) COLLATE utf8_czech_ci NOT NULL,
		`short_name` varchar(50) COLLATE utf8_czech_ci NOT NULL,
		`adm_flag` varchar(50) COLLATE utf8_czech_ci NOT NULL,
		`vhcn` tinyint(1) NOT NULL DEFAULT '0',
		`docsis` tinyint(1) NOT NULL DEFAULT '0',
		INDEX (`enabled`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"INSERT INTO cto_connection_types VALUES
	(1, 1, 'Prostřednictním ADSL', 'ADSL', 's2_xdsl', 0, 0),
	(2, 1, 'Prostřednictním VDSL', 'VDSL', 's2_xdsl', 0, 0),
	(3, 1, 'Prostřednictním xDSL (např. SDSL/SHDSL)', 'xDSL', 's2_xdsl', 0, 0),
	(4, 1, 'Prostřednictním volných pásem 2.4, 5 a 10 GHz', 'WIFI', 's2_wifi', 0, 0),
	(5, 1, 'Prostřednictním licencovaných pásem', 'FWA', 's2_fwa', 0, 0),
	(6, 1, 'Prostřednictním kabelového modemu', 'Kabel', 's2_catv', 0, 0),
	(8, 1, 'Prostřednictním FTTH', 'FTTH', 's2_ftth', 1, 0),
	(9, 1, 'Prostřednictním FTTB', 'FTTB', 's2_fttb', 1, 0),
	(10, 1, 'Prostřednictním FTTCab', 'FTTCab', 's2_xdsl', 0, 0),
	(11, 1, 'Prostřednictním satelitu', 'Satelit', 's2_other', 0, 0),
	(12, 1, 'Prostřednictním silnoproudého vedení', 'PLC', 's2_other', 0, 0),
	(13, 1, 'Prostřednictním jiného způsobu', 'Jiný způsob', 's2_other', 0, 0);",

	"ALTER TABLE `fees`
	CHANGE `default_speed_class_id` `speed_class_id` INT(11) NULL DEFAULT NULL;",
	
	"ALTER TABLE `fees`
	CHANGE `default_cto_connection_type` `cto_connection_type_id` INT(11) NULL DEFAULT NULL,
	ADD CONSTRAINT `fees_cto_connection_type` FOREIGN KEY (`cto_connection_type_id`) REFERENCES `cto_connection_types`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"UPDATE members_fees mf, fees f
	SET mf.cto_connection_type = f.cto_connection_type_id
	WHERE
	    mf.speed_class_id IS NOT NULL AND
	    mf.fee_id = f.id AND
	    mf.cto_connection_type IS NULL;",
	
	"INSERT INTO fees
	SELECT
		NULL,
	    f.enabled,
	    f.readonly,
	    f.type_id,
	    f.name,
	    f.special_type_id,
	    f.default_amount,
	    f.default_duration,
	    f.default_invoicing,
	    f.default_invoicing_auto,
	    f.default_invoicing_period,
	    f.default_invoicing_type,
	    f.default_invoicing_grouped_type,
	    f.default_invoicing_with_date,
	    f.default_account_assignment_id,
	    f.default_order_id,
	    mf.speed_class_id,
	    mf.cto_connection_type
	FROM members_fees mf, fees f
	WHERE mf.speed_class_id IS NOT NULL AND mf.fee_id = f.id AND (mf.speed_class_id <> f.speed_class_id OR mf.cto_connection_type <> f.cto_connection_type_id)
	GROUP BY f.id, mf.speed_class_id, mf.cto_connection_type;",
	
	"UPDATE members_fees mf, fees of, fees nf
	SET mf.fee_id = nf.id
	WHERE
	    mf.speed_class_id IS NOT NULL AND
	    mf.fee_id = of.id AND
	    (mf.speed_class_id <> of.speed_class_id OR mf.cto_connection_type <> of.cto_connection_type_id) AND
	    mf.speed_class_id = nf.speed_class_id AND
	    mf.cto_connection_type = nf.cto_connection_type_id AND
	    of.enabled = nf.enabled AND
	    of.readonly = nf.readonly AND
	    of.type_id = nf.type_id AND
	    of.name = nf.name AND
	    IFNULL(of.special_type_id, 0) = IFNULL(nf.special_type_id, 0) AND
	    of.default_amount = nf.default_amount AND
	    of.default_duration = nf.default_duration AND
	    of.default_invoicing = nf.default_invoicing AND
	    of.default_invoicing_auto = nf.default_invoicing_auto AND
	    IFNULL(of.default_invoicing_period, 0) = IFNULL(nf.default_invoicing_period, 0) AND
	    IFNULL(of.default_invoicing_type, 0) = IFNULL(nf.default_invoicing_type, 0) AND
	    IFNULL(of.default_invoicing_grouped_type, 0) = IFNULL(nf.default_invoicing_grouped_type, 0) AND
	    IFNULL(of.default_invoicing_with_date, 0) = IFNULL(nf.default_invoicing_with_date, 0) AND
	    IFNULL(of.default_account_assignment_id, 0) = IFNULL(nf.default_account_assignment_id, 0) AND
	    IFNULL(of.default_order_id, 0) = IFNULL(nf.default_order_id, 0)",

	"ALTER TABLE members_fees
	DROP FOREIGN KEY members_fees_ibfk_6,
	DROP `speed_class_id`,
	DROP `cto_connection_type`;",
   
	"CREATE TABLE `fee_groups` (
		`id` INT(11) NOT NULL AUTO_INCREMENT,
		`cto_connection_type_id` INT(11) NOT NULL,
		`name` VARCHAR(255) NOT NULL,
		PRIMARY KEY (`id`),
		INDEX (`cto_connection_type_id`)
	) ENGINE = InnoDB CHARSET=utf8 COLLATE utf8_czech_ci;",
	
	"ALTER TABLE `fee_groups`
	ADD CONSTRAINT `fee_groups_cto_connection_type` FOREIGN KEY (`cto_connection_type_id`) REFERENCES `cto_connection_types`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"INSERT INTO fee_groups
	SELECT NULL, cct.id, cct.name
	FROM address_points ap, cto_connection_types cct
	WHERE ap.cto_connection_type = cct.id
	GROUP BY cct.id",
	
	"CREATE TABLE `fee_groups_fees` (
		`fee_group_id` INT(11) NOT NULL,
		`fee_id` INT(11) NOT NULL,
		INDEX (`fee_group_id`),
		INDEX (`fee_id`)
	) ENGINE = InnoDB CHARSET=utf8 COLLATE utf8_czech_ci;",
	
	"ALTER TABLE `fee_groups_fees`
	ADD CONSTRAINT `fee_groups_fees_fee_group` FOREIGN KEY (`fee_group_id`) REFERENCES `fee_groups`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
	ADD CONSTRAINT `fee_groups_fees_fee` FOREIGN KEY (`fee_id`) REFERENCES `fees`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"INSERT INTO fee_groups_fees
	SELECT fg.id, f.id
	FROM cto_connection_types cct, fee_groups fg, fees f
	WHERE fg.cto_connection_type_id = cct.id AND f.cto_connection_type_id = cct.id AND f.enabled = 1;",
	
	"ALTER TABLE `address_points`
	ADD `fee_group_id` INT(11) NULL DEFAULT NULL AFTER `street_id`,
	ADD INDEX (`fee_group_id`),
	ADD CONSTRAINT `address_points_fee_group` FOREIGN KEY (`fee_group_id`) REFERENCES `fee_groups`(`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
	
	"UPDATE address_points ap, fee_groups fg
	SET ap.fee_group_id = fg.id
	WHERE ap.cto_connection_type = fg.cto_connection_type_id;",
	
	"ALTER TABLE `address_points`
	DROP `cto_connection_type`;",
	
	"UPDATE `axo`
	SET `section_value` = 'Cto_connection_types_Controller', `value` = 'cto_connection_types', `name` = 'Connection type according to CTO'
	WHERE `section_value` = 'Cto_Controller' AND `value` = 'cto'",
	
	"INSERT INTO axo
	SELECT MAX(id) + 1, 'Fee_groups_Controller', 'fee_groups', 'Fee groups' FROM axo;",
	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'Fee_groups_Controller', 'fee_groups');",
	
	"UPDATE `axo_map`
	SET `section_value` = 'Cto_connection_types_Controller', `value` = 'cto_connection_types'
	WHERE `axo_map`.`acl_id` = 38 AND `axo_map`.`section_value` = 'Cto_Controller' AND `axo_map`.`value` = 'cto'",
); // end of $upgrade_sql['1.2.0~alpha59']
