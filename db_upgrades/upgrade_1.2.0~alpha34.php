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
 * Comments and comments of redirections were stored without escaping and
 * printed raw (XSS, #1232). New ones are escaped on save, this escapes the
 * already stored ones. Existing HTML entities are kept, so comments which are
 * already escaped stay unchanged.
 *
 * @author Michal Kliment
 * @return boolean
 */
function upgrade_1_2_0_alpha34_after()
{
	$db = Database::instance();

	$escape = function ($text)
	{
		return htmlspecialchars(
				$text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8', FALSE
		);
	};

	$comments = $db->query("
		SELECT id, text FROM comments
		WHERE text LIKE '%<%' OR text LIKE '%>%' OR text LIKE '%\"%'
			OR text LIKE '%''%' OR text LIKE '%&%'
	");

	foreach ($comments as $comment)
	{
		$text = $escape($comment->text);

		if ($text !== $comment->text)
		{
			$db->update('comments', array('text' => $text), array
			(
				'id' => $comment->id
			));
		}
	}

	$redirections = $db->query("
		SELECT message_id, ip_address_id, comment FROM messages_ip_addresses
		WHERE comment LIKE '%<%' OR comment LIKE '%>%' OR comment LIKE '%\"%'
			OR comment LIKE '%''%' OR comment LIKE '%&%'
	");

	foreach ($redirections as $redirection)
	{
		$comment = $escape($redirection->comment);

		if ($comment !== $redirection->comment)
		{
			$db->update('messages_ip_addresses', array('comment' => $comment), array
			(
				'message_id'	=> $redirection->message_id,
				'ip_address_id'	=> $redirection->ip_address_id
			));
		}
	}

	return TRUE;
}
