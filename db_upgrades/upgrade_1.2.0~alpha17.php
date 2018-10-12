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
$upgrade_sql['1.2.0~alpha17'] = array
(
    "ALTER TABLE `connections`
    CHANGE `upload` `transmitted` INT(11) NOT NULL,
    CHANGE `download` `received` INT(11) NOT NULL;",

    "UPDATE config
    SET name = 'ulogd_traffic_min'
    WHERE name LIKE 'ulogd_bytes_min'",

    "DROP TABLE `ulog2_ct`",

    "CREATE TABLE `ulog2_ct` (
      `_ct_id` bigint(20) UNSIGNED NOT NULL,
      `oob_family` tinyint(3) UNSIGNED DEFAULT NULL,
      `orig_ip_saddr_bin` binary(16) DEFAULT NULL,
      `orig_ip_daddr_bin` binary(16) DEFAULT NULL,
      `orig_ip_protocol` tinyint(3) UNSIGNED DEFAULT NULL,
      `orig_l4_sport` int(5) DEFAULT NULL,
      `orig_l4_dport` int(5) DEFAULT NULL,
      `orig_raw_pktlen` bigint(20) DEFAULT '0',
      `orig_raw_pktcount` bigint(20) DEFAULT '0',
      `reply_ip_saddr_bin` binary(16) DEFAULT NULL,
      `reply_ip_daddr_bin` binary(16) DEFAULT NULL,
      `reply_ip_protocol` tinyint(3) UNSIGNED DEFAULT NULL,
      `reply_l4_sport` int(5) DEFAULT NULL,
      `reply_l4_dport` int(5) DEFAULT NULL,
      `reply_raw_pktlen` bigint(20) DEFAULT '0',
      `reply_raw_pktcount` bigint(20) DEFAULT '0',
      `icmp_code` tinyint(3) DEFAULT NULL,
      `icmp_type` tinyint(3) DEFAULT NULL,
      `ct_mark` bigint(20) DEFAULT '0',
      `flow_start_sec` int(10) DEFAULT '0',
      `flow_start_usec` int(10) DEFAULT '0',
      `flow_end_sec` int(10) DEFAULT '0',
      `flow_end_usec` int(10) DEFAULT '0'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",

    "DELIMITER \$\$",

    "CREATE FUNCTION `INSERT_CT`(`_oob_family` BIGINT, `_orig_ip_saddr` BINARY(16), `_orig_ip_daddr` BINARY(16), `_orig_ip_protocol` TINYINT(3) UNSIGNED, `_orig_l4_sport` INT(5), `_orig_l4_dport` INT(5), `_orig_bytes` BIGINT, `_orig_packets` BIGINT, `_reply_ip_saddr` BINARY(16), `_reply_ip_daddr` BINARY(16), `_reply_ip_protocol` TINYINT(3) UNSIGNED, `_reply_l4_sport` INT(5), `_reply_l4_dport` INT(5), `_reply_bytes` BIGINT, `_reply_packets` BIGINT, `_icmp_code` TINYINT(3), `_icmp_type` TINYINT(3), `_ct_mark` BIGINT, `_flow_start_sec` INT(10), `_flow_start_usec` INT(10), `_flow_end_sec` INT(10), `_flow_end_usec` INT(10)) RETURNS bigint(20) unsigned
    MODIFIES SQL DATA
    BEGIN
    	DECLARE var_member_id int(11);
    	DECLARE var_source_ip_address varchar(45);
    	DECLARE var_destination_ip_address varchar(45);
    	DECLARE var_transmitted int(11);
    	DECLARE var_received int(11);
    	DECLARE var_start_datetime datetime;
    	DECLARE var_end_datetime datetime;
    	DECLARE var_traffic_min int(11);

    	SET var_source_ip_address := REPLACE(INET6_NTOA(_orig_ip_saddr), '::ffff:', '');
    	SET var_destination_ip_address := REPLACE(INET6_NTOA(_orig_ip_daddr), '::ffff:', '');

    	SET var_transmitted := ROUND(_orig_bytes/1024);
    	SET var_received := ROUND(_reply_bytes/1024);

    	SET var_start_datetime := FROM_UNIXTIME(_flow_start_sec);
    	SET var_end_datetime := FROM_UNIXTIME(_flow_end_sec);

    	SET var_member_id := (
    		SELECT member_id
    		FROM access_logs
    		WHERE (
    			ipv4_address = var_source_ip_address OR
    			ipv6_address = var_source_ip_address)
    		AND (end_datetime IS NULL OR end_datetime > var_end_datetime)
    		ORDER BY start_datetime DESC
    		LIMIT 0,1
    	);

    	SET var_traffic_min := (
    		SELECT IFNULL(
    			(SELECT value FROM config WHERE name = 'ulogd_traffic_min'),
    			1
    		)
    	);

    	IF var_transmitted > var_traffic_min AND var_received > var_traffic_min THEN
    		INSERT INTO connections
    		VALUES
    		(
    			NULL,
    			var_member_id,
    			var_source_ip_address,
    			var_destination_ip_address,
    			var_transmitted,
    			var_received,
    			_orig_ip_protocol,
    			_orig_l4_sport,
    			_orig_l4_dport,
    			var_start_datetime,
    			var_end_datetime
    		);
    	END IF;

    	RETURN LAST_INSERT_ID();
    END\$\$",

    "DELIMITER ;",
); // end of $upgrade_sql['1.2.0~alpha17']
