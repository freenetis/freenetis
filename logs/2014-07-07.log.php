<?php defined('SYSPATH') or die('No direct script access.'); ?>

2014-07-07 9:58:50 -- error: Nezachycená PHP Error: Undefined variable: meber v souboru application/controllers/voip_calls.php na řádce 701   URL: cs/voip_calls/show_by_user/3185/1970-01-01/1970-01-01/100

2014-07-07 9:59:15 -- error: Nezachycená PHP Error: Undefined variable: member v souboru application/controllers/voip_calls.php na řádce 701   URL: cs/voip_calls/show_by_user/3185/1970-01-01/1970-01-01/100

2014-07-07 11:26:56 -- error: Nezachycená Kohana_Exception: invalid_method v souboru system/libraries/ORM.php na řádce 305   URL: cs/json/voip_member_names?term=mi

2014-07-07 11:26:59 -- error: Nezachycená Kohana_Exception: invalid_method v souboru system/libraries/ORM.php na řádce 305   URL: cs/json/voip_member_names?term=mik

2014-07-07 11:27:06 -- error: Nezachycená Kohana_Exception: invalid_method v souboru system/libraries/ORM.php na řádce 305   URL: cs/json/voip_member_names?term=a

2014-07-07 11:54:38 -- error: PHP fatal error in file /var/www/freenetis/system/libraries/ORM.php on line 121 with error: Class 'Phone_invoices_Model' not found   URL: cs/vat_rates/delete/13?path_qsurl=vat_rates%2Fshow_all

2014-07-07 13:01:41 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #36, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '3185')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('3185')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/members.php(2081): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): Members_Controller->show('3093')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/members/show/3093

2014-07-07 13:01:54 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #31, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '3185')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('3185')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/users.php(759): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): Users_Controller->show('3185')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/users/show/3185?path_qsurl=members%2Fshow%2F3093

2014-07-07 13:02:00 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #31, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '3185')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('3185')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/voip.php(256): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): VoIP_Controller->show('3185')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/voip/show/3185?path_qsurl=members%2Fshow%2F3093

2014-07-07 13:02:04 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #31, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '3185')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('3185')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/voip_calls.php(812): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): VoIP_calls_Controller->show_by_user('3185')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/voip_calls/show_by_user/3185?path_qsurl=voip%2Fshow%2F3185

2014-07-07 13:02:45 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #36, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '3185')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('3185')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/members.php(2081): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): Members_Controller->show('3093')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/members/show/3093

2014-07-07 13:02:59 -- error: Chyba transakce: Chyba v SQL dotazu - Unknown column 'user_id' in 'where clause' v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #31, true, '????SELECT COUN...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('????SELECT COUN...')
#2 /var/www/freenetis/application/models/preprocessor.php(37): Database->query('????SELECT COUN...', '3185')
#3 /var/www/freenetis/application/libraries/MY_Controller.php(877): Preprocessor_Model->has_phone_invoices('3185')
#4 /var/www/freenetis/application/views/main.php(215): Controller->build_menu()
#5 /var/www/freenetis/system/libraries/Controller.php(73): include('/var/www/freene...')
#6 /var/www/freenetis/system/libraries/View.php(205): Controller_Core->_kohana_load_view('/var/www/freene...', Array)
#7 /var/www/freenetis/application/controllers/voip_calls.php(449): View->render(true)
#8 /var/www/freenetis/system/core/Kohana.php(350): VoIP_calls_Controller->show_by_member('3093')
#9 [internal function]: Kohana::instance()
#10 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#11 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#12 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#13 {main}   URL: cs/voip_calls/show_by_member/3093

2014-07-07 15:43:30 -- error: Nezachycená PHP Error: Undefined variable: has_driver v souboru application/controllers/members.php na řádce 2059   URL: cs/members/show/3093?path_qsurl=voip%2Fshow_all%2F100%2Fmember_id%2FASC%2Fpage%2F1

2014-07-07 15:56:40 -- error: Nezachycená PHP Error: Undefined variable: voip_account v souboru application/controllers/members.php na řádce 2059   URL: cs/members/show/3093?path_qsurl=voip%2Fshow_all%2F100%2Fmember_id%2FASC%2Fpage%2F1

2014-07-07 15:56:58 -- error: Nezachycená PHP Error: Undefined variable: billing_has_driver v souboru application/views/members/show.php na řádce 276   URL: cs/members/show/3093?path_qsurl=voip%2Fshow_all%2F100%2Fmember_id%2FASC%2Fpage%2F1

