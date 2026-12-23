# -*- coding: utf-8 -*-
"""Rozhodnutí o nastavení (F2.5).

Typ klíče se nedá uhodnout z hodnoty: `'0'` v k/v tabulce může být vypnutý
přepínač i číslo. Autoritou je **formulář nastavení** staré verze
(`controllers/settings.php`), který u každého klíče říká, čím se vyplňuje —
`checkbox`, `dropdown`, `textarea` nebo `input`. U `input` rozhoduje výchozí
hodnota v `libraries/Settings.php`.
"""

DECIDED = "rozhodnuto 2026-10-20"
PLAN = "kapitola 5.5"
FORM = "formulář `controllers/settings.php`"
DEFAULTS = "`libraries/Settings.php`"

BOOL, INT, STRING = "bool", "int", "string"

WIDGET_TYPES = {
    "checkbox": BOOL,
    "dropdown": STRING,
    "textarea": STRING,
}

# Přepínače modulů. Ve formuláři nastavení nejsou — zapínají se jinde —
# takže typ jim neurčí ani formulář, ani výchozí hodnota v kódu. Autoritou
# je registr modulů `controllers/settings.php:34`, který je vyjmenovává.
MODULE_SWITCHES = {
    "allowed_subnets_enabled", "api_enabled", "approval_enabled",
    "connection_request_enable", "email_enabled", "finance_enabled",
    "forgotten_password", "ipv6_enabled", "keys_enabled",
    "membership_interrupt_enabled", "monitoring_enabled", "networks_enabled",
    "notification_enabled", "qos_enabled", "redirection_enabled",
    "sms_enabled", "snmp_enabled", "ticket_system_enabled", "works_enabled",
}
MODULE_SWITCHES_SOURCE = "registr modulů `controllers/settings.php:34`"

# Klíče, jejichž hodnota je tajemství. Ukládají se zašifrovaně (P2) a nesmí
# odejít v odpovědi. Stará verze je drží v otevřené podobě.
SECRET_PATTERNS = ("password", "token", "secret", "api_key", "private_key")

SECRET_EXCEPTIONS = {
    # Není tajemství, jen jméno sloupce nebo přepínač.
    "security_password_length",
    "security_password_level",
    "forgotten_password",
    "pasword_check_for_md5",
}

# Klíče, které se nepřevádějí: patří modulům, které se ruší (kapitola 8),
# nebo jsou provozním stavem, který si nová verze vede jinak.
DROPPED_PREFIXES = (
    "sms_",            # modul SMS se po převodu vypíná (kapitola 12)
    "vtiger",
    "cgi_",
    "ulogd_",
    "mobile_app",
    "imap_",
    "eon_",
    "phone_",
    "self_registration",
    "device_autobackup",  # modul se ruší (kapitola 8.2)
)

# Klíč, který by prefix zahodil, ale zůstat musí.
KEPT_DESPITE_PREFIX = {
    "sms_enabled": "modul SMS se portuje (8.1), jen se po převodu vypíná "
                   "a jeho nastavení driverů je odložené (kapitola 12) — "
                   "přepínač sám ale existovat musí",
    "self_registration_enable_approval_without_registration":
        "rozhoduje, jestli jde přijmout žadatel bez odevzdané přihlášky; "
        "žadatele přijímá i verze bez samoregistrace (F4.5)",
    "self_registration_enable_additional_payment":
        "zapíná doplatek za připojení před členstvím při přijetí žadatele (F4.5)",
}

DROPPED_KEYS = {
    "pasword_check_for_md5": "md5 fallback se zahodil (F2.3)",
    "cron_state": "běh cronu si nová verze vede ve `schedule:`",
    "cron_last_active": "běh cronu si nová verze vede ve `schedule:`",
    "db_schema_version": "verzi schématu si nová verze vede v `migrations`; "
                         "ve staré `config` je to text (`1.2.0~alpha35`), "
                         "zatímco výchozí hodnota v kódu je `0`, takže by "
                         "katalog čekal číslo",
    "action_logs_active": "auditní záznam se píše vždy, vypínat ho nejde "
                          "(rozhodnuto 2026-12-21, F4.17); stará verze bez "
                          "něj nepsala nic a skrývala „Logy akcí“",
    "last_mobile_app_version_notified": "stará mobilní aplikace skončila; "
                                        "`alpha35` klíč maže",
    "notification_phone_enabled": "stará mobilní aplikace skončila; "
                                  "`alpha35` klíč maže",
    "notification_server_token": "stará mobilní aplikace skončila; "
                                 "`alpha35` klíč maže",
    "notification_server_url": "stará mobilní aplikace skončila; "
                               "`alpha35` klíč maže",
    "default_applicant_speed_class": "stará verze ho nabízí i čte jen se "
                                     "zapnutou samoregistrací, která se "
                                     "nepřevádí (rozhodnuto 2026-12-22, F4.22); "
                                     "`subnets.applicant_speed_class_id` "
                                     "zůstává",
}

DROPPED_SOURCE = "kapitola 8, kapitola 12, " + DECIDED


# Klíče staré verze, které zdroje generátoru neřeknou nebo nemusí říct: kopie
# staré aplikace v tomhle repozitáři je starší než ony, nebo závisí na tom, co
# má zrovna živá `config`. Typ a výchozí hodnota jsou proto tady a mají
# přednost. Žádný `db_upgrades` je nepřidal, takže je zámek převodu nehlídá.
PINNED_DECIDED = "rozhodnuto 2026-12-22 (F4.20)"
PINNED_KEYS = {
    "default_member_type": (INT, "2", "typ, který předvyplní formulář nového člena; 2 je řádný člen",
                            "`libraries/Settings.php:99`"),
    "former_member_auto_device_remove_delay": (INT, "0", "za kolik měsíců po odchodu se bývalému členovi "
                                                         "smažou zařízení; 0 = hned",
                                               "`libraries/Settings.php:142`"),
    "registration_document": (STRING, "''", "klíč PDF na disku `files`, které se přikládá za stránky exportované "
                                            "přihlášky; soubor sám se převádí zvlášť",
                              "`controllers/members.php:4267`"),
    "variable_symbol_checksum_generator_seed": (INT, "0", "číslo, kterým generátor symbolů s kontrolním součtem "
                                                          "posouvá pořadí; vznikne s prvním symbolem",
                                                "`variable_key_generators/Checksum_Variable_Key_Generator.php:41`"),
    "office_enabled": (STRING, "''", "přepínač modulu, který přechází do klíčů; zůstává do portu klíčů, "
                                     "i když ho produkce nemá nastavený",
                       "`controllers/settings.php:88`"),
}


# Klíče, které stará verze nemá a nová je přidává. Každý nese svůj
# vlastní zdroj, protože nevznikly ze stejného rozhodnutí.
NEW_KEYS = {
    "ipv6_enabled": (BOOL, "false", "nový modul IPv6 (kapitola 5.18)",
                     "kapitola 5.18, " + DECIDED),
    "member_role_id": (INT, "0", "role, kterou v organizaci dostane hlavní uživatel nového nebo přijatého "
                                 "člena; 0 = žádná. Ve staré verzi pevná skupina 22",
                       "`models/aro_group.php:31`, F4.4"),
    "applicant_role_id": (INT, "0", "role hlavního uživatele žadatele o členství; přijetím se mění na "
                                    "`member_role_id`. Ve staré verzi pevná skupina 23",
                          "`models/aro_group.php:32`, F4.5"),
    "activity_log_keep_days": (INT, "365", "kolik dní se drží auditní záznam; 0 = "
                                           "nemazat. Poslední archivace záznamu, který "
                                           "je dosud v archivu, zůstává vždy",
                               "rozhodnuto 2026-12-21 (F4.17)"),
}

# Záloha a obnova (F2.0, kapitola 5.15). Příkaz bez rozvrhu a bez cíle není
# záloha, takže je všechno kolem ní nastavení, ne konstanta — a tím pádem
# něco, co správce mění za běhu, ne hodnota v `config/`.
BACKUP_DECIDED = "kapitola 5.15, rozhodnuto 2026-10-21"
BACKUP_KEYS = {
    "backup_enabled": (BOOL, "false", "zapnutí plánované zálohy"),
    "backup_disks": (STRING, "'local'", "cíle oddělené čárkou; disk z `config/filesystems.php`, "
                                        "takže místní cesta, SFTP i S3 jsou konfigurace, ne kód"),
    "backup_path": (STRING, "'freenetis-backup'", "složka na cíli, do které archivy padají"),
    "backup_schedule": (STRING, "'daily'", "jak často plánovaná záloha běží"),
    "backup_include_files": (BOOL, "false", "5,7 GB fotek se nemusí vozit denně, "
                                            "databáze je to podstatné"),
    "backup_encrypt": (BOOL, "false", "šifrování archivu; při odesílání mimo server doporučené"),
    "backup_password": (STRING, "''", "heslo k šifrovanému archivu — tajemství (P2)"),
    "backup_keep_archives": (INT, "7", "kolik archivů se na cíli drží; 0 = nemazat"),
    "backup_keep_days": (INT, "30", "jak dlouho se archiv drží, i když se vejde do počtu"),
}
for _key, (_kind, _default, _why) in BACKUP_KEYS.items():
    NEW_KEYS[_key] = (_kind, _default, _why, BACKUP_DECIDED)


def is_secret(key):
    if key in SECRET_EXCEPTIONS:
        return False
    return any(pattern in key for pattern in SECRET_PATTERNS)


def is_dropped(key):
    if key in KEPT_DESPITE_PREFIX:
        return False
    if key in DROPPED_KEYS:
        return True
    return any(key.startswith(prefix) for prefix in DROPPED_PREFIXES)
