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
 * The old Android mobile app was removed (#1314): its device tokens for
 * Firebase push notifications and its settings are dropped.
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha35'] = array
(
	"DROP TABLE IF EXISTS `api_account_devices`",

	"DELETE FROM `config` WHERE `name` IN
	(
		'mobile_app',
		'notification_phone_enabled',
		'notification_server_url',
		'notification_server_token',
		'last_mobile_app_version_notified'
	)",
);
