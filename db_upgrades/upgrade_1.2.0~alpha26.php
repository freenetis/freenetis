<?php defined("SYSPATH") or die("No direct script access.");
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
 * Adding IPv6 support to the system.
 * This upgrade includes necessary database changes and configuration updates
 * to enable IPv6 addressing for network devices and connections.
 *
 * @author Michal Kliment
 */
$upgrade_sql["1.2.0~alpha26"] = [
	"DELETE FROM ip_addresses WHERE member_id IS NOT NULL",

	"ALTER TABLE `ip_addresses`
	CHANGE `ip_address` `ip_address_text` VARCHAR(15) CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL,
	ADD `type` INT(11) NOT NULL AFTER `ip_address_text`,
	ADD `ip_address` VARBINARY(16) NOT NULL AFTER `type`,
	ADD INDEX `ip_addresses_type` (`type`),
	ADD INDEX `ip_addresses_ip_address` (`ip_address`),
	DROP FOREIGN KEY ip_addresses_ibfk_1,
	DROP INDEX `member_id`,
	DROP `member_id`;",

	"UPDATE ip_addresses
	SET ip_address = INET6_ATON(ip_address_text), type = 1;",

	"ALTER TABLE `ip_addresses` DROP `ip_address_text`;",
	
	"ALTER TABLE `subnets`
	CHANGE `network_address` `network_address_text` VARCHAR(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_czech_ci NULL DEFAULT NULL,
	ADD `member_id` INT(11) NULL DEFAULT NULL AFTER `id`,
	ADD `type` INT(11) NOT NULL AFTER `OSPF_area_id`,
	ADD `network_address` VARBINARY(16) NOT NULL AFTER `name`,
	ADD `prefix_length` INT(11) NOT NULL AFTER `network_address_text`,
	ADD INDEX `subnets_member_id` (`member_id`),
	ADD INDEX `subnets_type` (`type`),
	ADD INDEX `subnets_network_address` (`network_address`),
	ADD INDEX `subnets_prefix_length` (`prefix_length`),
	ADD CONSTRAINT `subnets_member` FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"UPDATE subnets
	SET
		type = 1,
		network_address = INET6_ATON(network_address_text),
		prefix_length = 32-log2((~inet_aton(netmask) & 0xffffffff) + 1)",
		
	"UPDATE subnets s, subnets_owners so
	SET s.member_id = so.member_id
	WHERE so.subnet_id = s.id",
	
	"DROP TABLE `subnets_owners`",
	
	"ALTER TABLE `subnets`
  	DROP `network_address_text`,
  	DROP `netmask`;",
	
	"CREATE FUNCTION `network_start`(
		`ip_address` VARBINARY(16),
		`prefix_length` INT(11)
	)
	RETURNS varbinary(16)
    DETERMINISTIC
    BEGIN
		RETURN UNHEX(
			RPAD(
				CONCAT(
					SUBSTRING(
						HEX(ip_address),
						1,
						FLOOR(prefix_length / 8) * 2
					),
					IFNULL(
						LPAD(
							CONV(
								FLOOR(
									CONV(
										SUBSTRING(
											HEX(ip_address),
											FLOOR(prefix_length / 8) * 2 + 1,
											2
										),
										16,
										10
									) / POW(2, 8 - MOD(prefix_length, 8))
								) * POW(2, 8 - MOD(prefix_length, 8)),
								10,
								16
							),
							2,
							'0'
						),
						''
					)
				),
				LENGTH(HEX(ip_address)),
				'0'
			)
		);
	END",
	
	"CREATE FUNCTION `network_end`(
		`ip_address` VARBINARY(16),
		`prefix_length` INT(11)
	)
	RETURNS varbinary(16)
    DETERMINISTIC
    BEGIN
	    RETURN UNHEX(
			RPAD(
				CONCAT(
				    SUBSTRING(HEX(ip_address), 1, FLOOR(prefix_length / 8) * 2),
					IFNULL(
				     	LPAD(
							CONV(
								FLOOR(
									CONV(
										SUBSTRING(
											HEX(ip_address),
											FLOOR(prefix_length / 8) * 2 + 1,
											2
										),
										16,
										10
									) /  POW(2, 8 - MOD(prefix_length, 8))
								) * POW(2, 8 - MOD(prefix_length, 8)) + POW(2, 8 - MOD(prefix_length, 8)) - 1,
								10,
								16
							),
				        	2,
				         	'0'
				        ),
				      	''
				    )
				),
				LENGTH(HEX(ip_address)),
				'F'
			)
	    );
	END",
]; // end of $upgrade_sql['1.2.0~alpha26']
