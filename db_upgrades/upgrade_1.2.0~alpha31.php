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
 * Monitoring notifications are rendered with list of all hosts (variable
 * hosts), messages with old single-host format are converted (#1284).
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha31'] = array
(
	"UPDATE messages
	SET email_text = CONCAT(
		'{% for host in hosts %}',
		REPLACE(REPLACE(REPLACE(REPLACE(email_text,
			'{{ device_name }}', '{{ host.device_name }}'),
			'{{device_name}}', '{{ host.device_name }}'),
			'{{ state_changed_date }}', '{{ host.state_changed_date }}'),
			'{{state_changed_date}}', '{{ host.state_changed_date }}'),
		'{% endfor %}'
	)
	WHERE type IN (14, 15) AND email_text IS NOT NULL
		AND email_text NOT LIKE '%hosts%'",

	// name is used as subject of e-mail
	"UPDATE messages SET name = 'Host is unreachable'
	WHERE type = 14 AND name LIKE '%device_name%'",

	"UPDATE messages SET name = 'Host is again reachable'
	WHERE type = 15 AND name LIKE '%device_name%'",
);
