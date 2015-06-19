<?php defined('SYSPATH') or die('No direct script access.'); ?>

2013-11-12 17:17:16 -- error: Chyba transakce: Chyba v SQL dotazu - VALUES LESS THAN value must be strictly increasing for each partition v souboru /var/www/freenetis/system/libraries/drivers/Database/Mysql.php na řádku 374 - 
Zásobník #0 /var/www/freenetis/system/libraries/drivers/Database/Mysql.php(99): Mysql_Result->__construct(false, Resource id #32, true, '??????ALTER TAB...')
#1 /var/www/freenetis/system/libraries/Database.php(187): Database_Mysql_Driver->query('??????ALTER TAB...')
#2 /var/www/freenetis/db_upgrades/upgrade_1.0.0~rc9.php(65): Database->query('??????ALTER TAB...')
#3 [internal function]: upgrade_1_0_0_rc9_after()
#4 /var/www/freenetis/application/libraries/Version.php(360): call_user_func('upgrade_1_0_0_r...')
#5 /var/www/freenetis/application/controllers/installation.php(455): Version::make_db_up_to_date()
#6 /var/www/freenetis/system/core/Kohana.php(341): Installation_Controller->index()
#7 [internal function]: Kohana::instance()
#8 /var/www/freenetis/system/core/Event.php(217): call_user_func(Array)
#9 /var/www/freenetis/system/core/Bootstrap.php(55): Event::run('system.execute')
#10 /var/www/freenetis/index.php(112): require('/var/www/freene...')
#11 {main}   URL: cs/installation

