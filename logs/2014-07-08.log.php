<?php defined('SYSPATH') or die('No direct script access.'); ?>

2014-07-08 10:53:08 -- error: Nezachycená PHP Error: Trying to get property of non-object v souboru application/views/members/show.php na řádce 309   URL: cs/members/show/3093?path_qsurl=voip%2Fshow_all

2014-07-08 10:53:25 -- error: Nezachycená PHP Error: Trying to get property of non-object v souboru application/views/members/show.php na řádce 309   URL: cs/members/show/3093?path_qsurl=voip%2Fshow_all

2014-07-08 15:49:22 -- error: Nezachycená PHP Error: SoapClient::SoapClient(http://isp.ipex.cz/B2BWS/is.wsdl2): failed to open stream: HTTP request failed! HTTP/1.1 404 Not Found
 v souboru application/libraries/voip/Ipex_Voip.php na řádce 368   URL: cs/settings/voip

2014-07-08 16:21:20 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #36, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '625')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('625')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/members.php(307): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(341): Members_Controller->show_all()
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/members/show_all

2014-07-08 16:21:53 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #31, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '625')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('625')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/users.php(222): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(341): Users_Controller->show_all()
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/users/show_all

2014-07-08 16:23:41 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #36, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '625')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('625')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/members.php(307): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(341): Members_Controller->show_all()
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/members/show_all

2014-07-08 16:24:12 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #31, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '625')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('625')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/users.php(759): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): Users_Controller->show('3158')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/users/show/3158?path_qsurl=users%2Fshow%2F625

2014-07-08 16:24:28 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #31, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '625')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('625')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/users.php(759): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): Users_Controller->show('3158')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/users/show/3158?path_qsurl=users%2Fshow%2F625

2014-07-08 16:24:45 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #36, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '625')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('625')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/members.php(307): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(341): Members_Controller->show_all()
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/members/show_all?path_qsurl=users%2Fshow%2F625

