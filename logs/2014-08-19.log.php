<?php defined('SYSPATH') or die('No direct script access.'); ?>

2014-08-19 11:52:35 -- error: PHP fatal error in file /var/www/freenetis/application/controllers/settings.php on line 2989 with error: Using $this when not in object context   URL: cs/settings/voip

2014-08-19 12:05:50 -- error: Nezachycená PHP Error: call_user_func() expects parameter 1 to be a valid callback, class 'Nfx_Voip_Settings' does not have a method 'valid_voip_fee' v souboru application/libraries/forge/Form_Input.php na řádce 676   URL: cs/settings/voip

2014-08-19 16:31:43 -- error: Nezachycená Kohana_Exception: invalid_method v souboru system/libraries/ORM.php na řádce 305   URL: cs/voip/show_all?path_qsurl=settings%2Fvoip

2014-08-19 16:32:12 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - You have an error in your SQL syntax; check the manual that corresponds to your MySQL server version for the right syntax to use near '.member_id AS member_id,
						members.name AS mname,
						voip_sips.provider,
' at line 5 v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/voip/show_all?path_qsurl=settings%2Fvoip

2014-08-19 16:32:39 -- error: Nezachycená PHP Error: Undefined variable: user v souboru application/controllers/voip.php na řádce 197   URL: cs/voip/show/66?path_qsurl=voip%2Fshow_all%2F100%2Fprovider%2FDESC%2Fpage%2F1

2014-08-19 16:32:40 -- error: Nezachycená PHP Error: Undefined variable: user v souboru application/controllers/voip.php na řádce 197   URL: cs/voip/show/67?path_qsurl=voip%2Fshow_all%2F100%2Fprovider%2FDESC%2Fpage%2F1

2014-08-19 16:33:42 -- error: Nezachycená PHP Error: Undefined variable: voip v souboru application/views/voip/show.php na řádce 6   URL: cs/voip/show/66?path_qsurl=voip%2Fshow_all%2F100%2Fprovider%2FDESC%2Fpage%2F1

2014-08-19 17:14:41 -- error: PHP fatal error in file /var/www/freenetis/application/controllers/members.php on line 1406 with error: Call to undefined method Voip_sip_Model::get_provider()   URL: cs/members/show/2104?path_qsurl=voip%2Fshow%2F66

2014-08-19 17:14:42 -- error: PHP fatal error in file /var/www/freenetis/application/controllers/voip_calls.php on line 122 with error: Call to undefined method Voip_sip_Model::get_provider()   URL: cs/voip_calls/show_by_member/2104/2?path_qsurl=voip%2Fshow%2F66

