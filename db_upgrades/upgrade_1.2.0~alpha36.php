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
 *
 *
 * @author Jakub Juracka
 */
$upgrade_sql['1.2.0~alpha36'] = array
(
        "INSERT INTO axo_map VALUES (38, 'Settings_Controller', 'api_settings')",
        "INSERT INTO axo VALUES (279, 'Settings_Controller', 'api', 'API')",
        "INSERT INTO config VALUES ('api_remote_server_address', '')",
        "INSERT INTO config VALUES ('api_remote_server_login', '')",
        "INSERT INTO config VALUES ('api_remote_server_token', '')",
        "INSERT INTO config VALUES ('notification_nopaid_group', '47')",
        "INSERT INTO config VALUES ('notification_nopaid_notif', '1')",
        "INSERT INTO enum_types VALUES (DEFAULT, 1, 'Waiting for membership', '1')",
        "ALTER TABLE `members` ADD `import_id` INT(11) NULL DEFAULT NULL AFTER `sequence_id`",
        "INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
        (DEFAULT, 'Formulář pro uživatele čekající na členství', NULL, '<p>Vážený člene sdružení,</p>\n<p>věnujte, prosím, pozornost následujícímu emailu.</p>\n<p> </p>\n<p>Od <strong>1.1.2020</strong> dojde k ukončení vašeho členství ve sdružení Unart z.s. a tím i k omezení přístupu k veřejnému internetu. Pro přístup k internetu i po tomto datu bude nutné uzavřít smlouvu se společností <strong>Unartel s.r.o.</strong>. </p>\n<p>Více informací naleznete na níže uvedené internetové adrese, kde je rovněž k dispozici formulář na případné doplnění chybějících údajů pro vygenerování smlouvy.</p>\n<p> </p>\n<p>{remote_address}</p>\n<p> </p>\n<p>S pozdravem,</p>\n<p>podpora Unartel s.r.o.. </p>', 'Vazeny clene sdruzeni,\nna email({email}) jsme Vam zaslali zpravu o zmene podminek pristupu k verejnemu internetu v nasi siti. Prosim, venujte ji pozornost. Pokud Vam email nedorazil, kontaktujte nas na tel. cisle: 774 720 196. \nHezky den,\npodpora Unartel s.r.o..', 31, 0, 0);",
        "INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
            (DEFAULT, 'Upozornění pro administrátory na nově odeslané upozornění na neplacení', NULL, '<p>Právě bylo odesláno <strong>{total_count} upozornění na nezaplacené faktury.</strong><br /><br /><br /></p>\n<p>Celkem odesláno <strong>{count_g1} </strong>upozornění na faktury po splatnosti {g1_start}-{g1_end} dní uživatelům s ID:<br />[{g1_ids}].</p>\n<p> </p>\n<p>Celkem odesláno <strong>{count_g2} </strong>upozornění na faktury po splatnosti {g2_start}-{g2_end} dní uživatelům s ID:<br />[{g2_ids}].</p>\n<p> </p>\n<p>Celkem odesláno <strong>{count_g3} </strong>upozornění na faktury po splatnosti {g3_start}-{g3_end} dní uživatelům s ID:<br />[{g3_ids}].</p>\n<p> </p>\n<p>Celkem odesláno <strong>{count_g4} </strong>upozornění na faktury po splatnosti {g4_start}-{g4_end} dní uživatelům s ID:<br />[{g4_ids}].</p>\n<p> </p>\n<p>Celkem odesláno <strong>{count_g5} </strong>upozornění na faktury po splatnosti {g5_start}-{g5_end} dní uživatelům s ID:<br />[{g5_ids}]. </p>', NULL, 32, 1, 0);",
        "ALTER TABLE `files` CHANGE `data` `data` LONGBLOB NULL DEFAULT NULL;",
        "ALTER TABLE `files` ADD `path` VARCHAR(255) NULL DEFAULT NULL AFTER `data`;"
        
    
); // end of $upgrade_sql['1.2.0~alpha36']
