<?php defined('SYSPATH') or die('No direct script access.'); ?>

2014-09-11 14:20:31 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #36, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '2248')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('2248')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/members.php(2072): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): Members_Controller->show('2222')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/members/show/2222

2014-09-11 14:21:55 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #36, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '2248')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('2248')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/members.php(2072): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): Members_Controller->show('2222')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/members/show/2222

2014-09-11 14:22:00 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #31, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '2248')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('2248')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/devices.php(614): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): Devices_Controller->show_by_user('2248')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/devices/show_by_user/2248?path_qsurl=members%2Fshow%2F2222

2014-09-11 14:24:08 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #33, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '2248')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('2248')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/invoices.php(357): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): Invoices_Controller->show_by_member('2222')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/invoices/show_by_member/2222

