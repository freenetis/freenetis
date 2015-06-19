<?php defined('SYSPATH') or die('No direct script access.'); ?>

2014-06-17 11:15:39 -- error: Nezachycená PHP Error: Trying to get property of non-object v souboru application/controllers/phone_groups.php na řádce 585   URL: cs/phone_groups/add_phone_number/3?noredirect=1&path_qsurl=phone_groups%2Fshow%2F3&noredirect=1&noredirect=1

2014-06-17 11:15:49 -- error: Nezachycená PHP Error: Trying to get property of non-object v souboru application/controllers/phone_groups.php na řádce 585   URL: cs/phone_groups/add_phone_number/3?path_qsurl=phone_groups%2Fshow%2F3

2014-06-17 14:15:47 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #36, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '3222')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('3222')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/members.php(2081): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): Members_Controller->show('3126')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/members/show/3126

2014-06-17 14:17:09 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #36, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '1109')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('1109')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/members.php(2081): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): Members_Controller->show('1109')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/members/show/1109

2014-06-17 15:50:27 -- error: Nezachycená Kohana_Exception: invalid_method v souboru system/libraries/ORM.php na řádce 305   URL: cs/phone_invoices/show_by_user/578

2014-06-17 16:05:04 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Unknown column 'pg.member' in 'where clause' v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/phone_groups/show_all?on%5B0%5D=1&types%5B0%5D=member&opers%5B0%5D=1&values%5B0%5D%5B%5D=adam&tables%5Bmember_id%5D=pg&tables%5Bname%5D=pg&tables%5Bmember%5D=pg&tables%5Btype%5D=pg&types%5B1%5D=member_id&opers%5B1%5D=5&values%5B1%5D%5B0%5D=

