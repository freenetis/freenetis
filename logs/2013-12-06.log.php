<?php defined('SYSPATH') or die('No direct script access.'); ?>

2013-12-06 10:56:12 -- error: Nezachycená Exception: Chyba - špatné nastavení názvů sloupců pro Vtiger v souboru application/controllers/members.php na řádce 4847   URL: cs/members/vtiger_sync

2013-12-06 10:57:45 -- error: Nezachycená Exception: Chyba - špatné nastavení názvů sloupců pro Vtiger email1 v souboru application/controllers/members.php na řádce 4847   URL: cs/members/vtiger_sync

2013-12-06 10:58:01 -- error: Nezachycená Exception: Chyba - špatné nastavení názvů sloupců pro Vtiger email v souboru application/controllers/members.php na řádce 4847   URL: cs/members/vtiger_sync

2013-12-06 11:20:57 -- error: Nezachycená PHP Error: array_key_exists() expects parameter 2 to be array, boolean given v souboru application/controllers/members.php na řádce 4963   URL: cs/members/vtiger_sync

2013-12-06 11:33:30 -- error: Nezachycená PHP Error: Undefined variable: records v souboru application/controllers/members.php na řádce 4956   URL: cs/members/vtiger_sync

2013-12-06 11:39:17 -- error: PHP fatal error in file /var/www/freenetis/application/controllers/members.php on line 4956 with error: Call to undefined function print_f()   URL: cs/members/vtiger_sync

2013-12-06 11:43:16 -- error: Nezachycená PHP Error: Undefined variable: records v souboru application/controllers/members.php na řádce 4956   URL: cs/members/vtiger_sync

2013-12-06 11:55:29 -- error: Nezachycená PHP Error: Undefined index: id v souboru application/controllers/members.php na řádce 5052   URL: cs/members/vtiger_sync

2013-12-06 12:16:28 -- error: Nezachycená PHP Error: Undefined index: id v souboru application/controllers/members.php na řádce 5054   URL: cs/members/vtiger_sync

2013-12-06 12:46:46 -- error: Chyba transakce: Chyba v SQL dotazu - Got error 28 from storage engine v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #36, true, 'SHOW COLUMNS FR...')
#1 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(334): Database_Mysql_Driver->query('SHOW COLUMNS FR...')
#2 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(308): Database_Mysql_Driver->field_data('groups_aro_map')
#3 /var/www/freenetis/system/libraries/Database.php(1188): Database_Mysql_Driver->list_fields('groups_aro_map')
#4 /var/www/freenetis/system/libraries/ORM.php(1131): Database->list_fields('groups_aro_map')
#5 /var/www/freenetis/system/libraries/ORM.php(1001): ORM_Core->list_fields()
#6 /var/www/freenetis/system/libraries/ORM.php(202): ORM_Core->reload_columns()
#7 /var/www/freenetis/system/libraries/ORM.php(143): ORM_Core->__initialize()
#8 /var/www/freenetis/application/libraries/MY_Controller.php(502): ORM_Core->__construct()
#9 /var/www/freenetis/application/libraries/MY_Controller.php(559): Controller->acl_check('Accounts_Contro...', 'transfers', 'view', 1, false)
#10 /var/www/freenetis/application/libraries/MY_Controller.php(665): Controller->acl_check_view('Accounts_Contro...', 'transfers', 1)
#11 /var/www/freenetis/application/libraries/MY_Controller.php(282): Controller->preprocessor()
#12 /var/www/freenetis/system/core/Kohana.php(324): Controller->__construct()
#13 [internal function]: Kohana::instance()
#14 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#15 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#16 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#17 {main}   URL: cs/members/vtiger_sync
2013-12-06 12:46:48 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Got error 28 from storage engine v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/members/vtiger_sync

2013-12-06 12:47:00 -- error: Chyba transakce: Chyba v SQL dotazu - Got error 28 from storage engine v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na ř2013-12-06 13:30:09 -- error: Nezachycená PHP Error: Undefined index: 1 v souboru application/controllers/members.php na řádce 5304   URL: cs/members/vtiger_sync

2013-12-06 14:30:39 -- error: Nezachycená PHP Error: Undefined index: id v souboru application/controllers/members.php na řádce 5056   URL: cs/members/vtiger_sync

