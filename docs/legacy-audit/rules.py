# -*- coding: utf-8 -*-
"""Verdikt na soubor podle kapitoly 8 plánu přepisu (rozhodnuto 2026-09-30
a 2026-10-02). Pravidlo nese odkaz na místo, kde to bylo rozhodnuto - verdikt
bez zdroje je domněnka, ne rozhodnutí.

Verdikty:
  port       portuje se do nové verze
  podmíněně  portuje se s podmínkou, kterou musí někdo posoudit
  přepsat    nová implementace, ne port
  zahodit    rozhodnuto, že se neportuje
  zaniká     mizí samo s přechodem na Laravel (framework, views, bridge)
  ?          kapitola 8 to nepokrývá - čeká na rozhodnutí
"""

PORT, COND, REWRITE, DROP, GONE, OPEN = "port", "podmíněně", "přepsat", "zahodit", "zaniká", "?"

# (oblast, jméno nebo prefix, verdikt, důvod, zdroj)
RULES = [
    # --- controllers ---------------------------------------------------
    ("controllers", "phone_invoices.php", DROP, "modul se ruší", "8.2"),
    ("controllers", "phone_operators.php", DROP, "modul se ruší", "8.2"),
    ("controllers", "private_phone_contacts.php", DROP, "modul se ruší", "8.2"),
    ("controllers", "eon.php", DROP, "token vypršel 2022", "8.2"),
    ("controllers", "traffic.php", DROP, "ulogd se ruší, data se nepřenáší", "8.2"),
    ("controllers", "acl.php", DROP, "nahrazuje spatie + Policies", "8.2, 5.5"),
    ("controllers", "aro_groups.php", DROP, "nahrazuje spatie + Policies", "8.2, 5.5"),
    ("controllers", "tools.php", COND, "ssh a whois se ruší; co zbyde z tools/index, musí někdo říct", "8.2"),
    ("controllers", "stats.php", REWRITE, "dnes Google Charts", "8.1"),
    ("controllers", "network_map.php", REWRITE, "přepsat na Leaflet", "8.1"),
    ("controllers", "office.php", COND, "projít proti keys, zbytek zahodit", "8.1"),
    ("controllers", "connection_requests.php", COND, "jen pokud nebude moc práce", "8.1"),
    ("controllers", "registration.php", COND, "self_registration je v produkci vypnuté", "8.1"),
    ("controllers", "api.php", COND, "portovat po vyčištění", "8.1"),
    ("controllers", "api_accounts.php", COND, "účty zůstávají, správa po vyčištění", "8.1, 8.3"),
    ("controllers", "export.php", COND, "zůstává CSV a vCard, exporty faktur se ruší", "8.1, 8.2"),
    ("controllers", "filter_queries.php", COND, "nahrazuje grid_views, data se převedou", "8.1, 5.2.4"),
    ("controllers", "js.php", GONE, "legacy JS mizí s frontendem", "8.4"),
    ("controllers", "json.php", GONE, "nahrazuje /app/v1", "8.4"),
    ("controllers", "installation.php", GONE, "nahrazuje /install/status a freenetis:install", "8.4, 5.9"),
    ("controllers", "setup_config.php", GONE, "nahrazuje .env a nastavení", "8.4, 5.9"),
    ("controllers", "scheduler.php", GONE, "nahrazuje scheduler Laravelu", "8.4, 5.6"),
    ("controllers", "unit_tester.php", GONE, "nahrazuje Pest", "8.4, 5.10"),
    ("controllers", "languages.php", GONE, "jazyk přes Accept-Language", "8.4, 4.2"),
    ("controllers", "redirect.php", PORT, "captive portal zůstává, jako route s minimem middleware", "P1, 8.1"),
    ("controllers", "web_interface.php", PORT, "stroje, nově /machine/v1", "5.4, 8.3"),
    ("controllers", "frontend.php", GONE, "most pro dnešní frontend; v nové verzi je /app/v1", "4.1"),
    ("controllers", "errors.php", GONE, "chybové stránky řeší framework", "8.4"),
    ("controllers", "index.html", GONE, "zástupný soubor", "-"),
    # --- api_endpoints (8.3) --------------------------------------------
    ("controllers/api_endpoints", "Network_Link.php", PORT, "volá brána pilot-gw1", "8.3"),
    ("controllers/api_endpoints", "Qos.php", PORT, "volá brána pilot-gw1", "8.3"),
    ("controllers/api_endpoints", "Redirection.php", PORT, "volá brána pilot-gw1", "8.3"),
    ("controllers/api_endpoints", "Export_Member.php", PORT, "integrace profreenetis", "8.3"),
    ("controllers/api_endpoints", "*", DROP, "volala jen ukončená mobilní aplikace", "8.3"),
    # --- libraries -------------------------------------------------------
    ("libraries", "MY_Controller.php", GONE, "nahrazují controllery Laravelu", "8.4"),
    ("libraries", "Forge.php", GONE, "přechází do app/Ui/", "8.4, 5.2"),
    ("libraries", "Grid.php", GONE, "přechází do app/Ui/", "8.4, 5.2"),
    ("libraries", "forge/", GONE, "přechází do app/Ui/", "8.4, 5.2"),
    ("libraries", "grid/", GONE, "přechází do app/Ui/", "8.4, 5.2"),
    ("libraries", "Settings.php", GONE, "nahrazuje typovaná settings třída", "8.4, 5.5"),
    ("libraries", "Version.php", GONE, "nahrazuje /version", "8.4, 5.3"),
    ("libraries", "SqlScriptParser.php", GONE, "nahrazují migrace", "8.4"),
    ("libraries", "Image.php", GONE, "nahrazuje knihovna frameworku", "8.4"),
    ("libraries", "ExcelWriterXML", GONE, "nahrazuje knihovna frameworku", "8.4"),
    ("libraries", "Curl_HTTP_Client.php", GONE, "nahrazuje HTTP klient frameworku", "8.4"),
    ("libraries", "API_request.php", GONE, "nahrazuje HTTP klient frameworku", "8.4"),
    ("libraries", "TextEditor.php", GONE, "editor je věc frontendu", "8.4"),
    ("libraries", "Device_autobackup.php", DROP, "ruší se", "8.2"),
    ("libraries", "Eon.php", DROP, "ruší se", "8.2"),
    ("libraries", "Ssh.php", DROP, "nepoužívá se a v kontejneru nefunguje", "8.2, 5.13"),
    ("libraries", "Ssh_ubiquiti.php", DROP, "nepoužívá se a v kontejneru nefunguje", "8.2, 5.13"),
    ("libraries", "Sms_Klikniavolej.php", DROP, "driver se neportuje", "12"),
    ("libraries", "Sms_Soudvinv100.php", DROP, "driver se neportuje", "12"),
    ("libraries", "Sms.php", PORT, "zjednodušit na jednu službu (Sms_operator)", "12, 5.7"),
    ("libraries", "Parser_ED_Invoice.php", DROP, "import faktur se ruší", "8.2"),
    ("libraries", "Parser_Pohoda_Invoice.php", DROP, "import faktur se ruší", "8.2"),
    ("libraries", "Parser_Phone_Invoice.php", DROP, "telefonní faktury se ruší", "8.2"),
    ("libraries", "phone_invoice_parsers/", DROP, "telefonní faktury se ruší", "8.2"),
    ("libraries", "parser_vodafone_invoice_models/", DROP, "telefonní faktury se ruší", "8.2"),
    ("libraries", "dbase/", DROP, "import dBase se ruší", "8.2"),
    ("libraries", "vtwsclib/", DROP, "vtiger se ruší", "8.2"),
    ("libraries", "Phone_notifications.php", DROP, "mobilní aplikace skončila", "8.2"),
    ("libraries", "Bank_Statement_File_Importer.php", PORT, "bankovní importy zůstávají", "8.1"),
    ("libraries", "importers/", PORT, "bankovní importy zůstávají", "8.1"),
    ("libraries", "Ruian.php", PORT, "RÚIAN/ČÚZK zůstává", "8.1"),
    ("libraries", "snmp/", PORT, "modul snmp zůstává", "8.1"),
    ("libraries", "Snmp_Factory.php", PORT, "modul snmp zůstává", "8.1"),
    # --- views, i18n, vendors --------------------------------------------
    ("views", "*", GONE, "backend přestává posílat HTML", "8.4"),
    ("vendors", "phpax-rs/", GONE, "nahrazuje routing Laravelu", "8.4"),
    ("vendors", "php-http-auth-server/", GONE, "nahrazuje Sanctum", "8.4, 5.4"),
]

RULES += [
    # --- models ----------------------------------------------------------
    ("models", "phone_", DROP, "telefonní faktury se ruší", "8.2"),
    ("models", "private_users_contact.php", DROP, "soukromé telefonní kontakty se ruší", "8.2"),
    ("models", "members_traffic.php", DROP, "ulogd se ruší", "8.2"),
    ("models", "ip_addresses_traffic.php", DROP, "ulogd se ruší", "8.2"),
    ("models", "ulog2_ct.php", DROP, "ulogd se ruší", "8.2"),
    ("models", "acl.php", DROP, "nahrazuje spatie", "8.2, 5.5"),
    ("models", "aco.php", DROP, "nahrazuje spatie", "8.2, 5.5"),
    ("models", "axo.php", DROP, "nahrazuje spatie", "8.2, 5.5"),
    ("models", "aro_group.php", DROP, "nahrazuje spatie", "8.2, 5.5"),
    ("models", "groups_aro_map.php", DROP, "nahrazuje spatie", "8.2, 5.5"),
    ("models", "api_account_device.php", DROP, "mobilní aplikace skončila", "8.2, 8.3"),
    ("models", "invoice_template.php", DROP, "šablony faktur se ruší (6 řádků dat)", "8.2"),
    ("models", "monitor_host.php", DROP, "monitoring_hosts se ruší, sonda je nová", "5.12"),
    ("models", "filter_query.php", COND, "data se převedou do grid_views", "8.1, 5.2.4"),
    ("models", "config.php", GONE, "nahrazuje typovaná settings třída", "8.4, 5.5"),
    ("models", "preprocessor.php", GONE, "mechanika MY_Controller kvůli paměti; v Eloquentu je to eager loading, metody se rozpadnou do domén", "8.5, 3.4"),
    ("models", "index.html", GONE, "zástupný soubor", "-"),
    # --- helpers (rozpad podle 5.14) --------------------------------------
    ("helpers", "callback.php", GONE, "5063 ř. renderování gridů → app/Ui/ a doména", "8.4, 5.14"),
    ("helpers", "form.php", GONE, "renderování formulářů → app/Ui/", "8.4, 5.14"),
    ("helpers", "html.php", GONE, "generování HTML backend přestává dělat", "8.4, 5.14"),
    ("helpers", "breadcrumbs.php", GONE, "drobečky jsou metadata odpovědi", "5.2, 5.14"),
    ("helpers", "help.php", GONE, "nápověda je metadata odpovědi", "5.2, 5.14"),
    ("helpers", "url_lang.php", GONE, "jazyk mizí z URL", "4.2, 8.4"),
    ("helpers", "url_tpath.php", GONE, "jazyk mizí z URL", "4.2, 8.4"),
    ("helpers", "url.php", GONE, "nahrazuje routing frameworku", "8.4, 5.14"),
    ("helpers", "status.php", GONE, "stavové hlášky jsou součást obálky odpovědi", "5.2"),
    ("helpers", "imap.php", DROP, "IMAP → tikety se ruší", "8.2"),
    ("helpers", "imap_message.php", DROP, "IMAP → tikety se ruší", "8.2"),
    ("helpers", "test.php", GONE, "dvě metody nad dynamickými objekty; s typovaným kódem zanikají", "5.14"),
    ("helpers", "feed.php", DROP, "nikdo ho nevolá (ověřeno hledáním feed:: v application/)", "-"),
    ("helpers", "db.php", GONE, "nahrazuje Eloquent a query objekty", "3.4, 5.14"),
    ("helpers", "module.php", PORT, "přepínače modulů zůstávají, nově Support/Modules", "5.5"),
    # --- services ----------------------------------------------------------
    ("services", "AclService.php", DROP, "nahrazuje spatie + Policies", "8.2, 5.5"),
    ("services", "DatabaseInitService.php", GONE, "nahrazují migrace a freenetis:install", "8.4, 5.9"),
    ("services", "DatabaseService.php", GONE, "nahrazují migrace", "8.4"),
    ("services", "SetupService.php", GONE, "nahrazuje freenetis:install", "8.4, 5.9"),
    ("services", "ExpirationCalcService.php", PORT, "výpočet expirace členství, charakterizační testy", "7"),
    # --- vendors -----------------------------------------------------------
    ("vendors", "unit_tester/", GONE, "nahrazuje Pest", "8.4, 5.10"),
    ("vendors", "axo_doc/", DROP, "katalog ACL; poslouží jen při převodu na spatie", "5.5"),
    ("vendors", "proj4php/", DROP, "jediné použití je Ruian::transform_coordinates (WGS84 ↔ Křovák); umí to PostGIS přes ST_Transform", "8.5, K12"),
    ("vendors", "vendor/", GONE, "composer závislosti se vybírají znovu", "5.13"),
    ("vendors", "composer.json", GONE, "composer závislosti se vybírají znovu", "5.13"),
    ("vendors", "composer.lock", GONE, "composer závislosti se vybírají znovu", "5.13"),
]

AREA_DEFAULTS = {
    "controllers": (PORT, "doména zůstává, port po doménách", "8.1, fáze 5"),
    "controllers/api_endpoints": (DROP, "volala jen ukončená mobilní aplikace", "8.3"),
    "models": (PORT, "port do Eloquentu", "3.4, fáze 3"),
    "libraries": (OPEN, "kapitola 8 tenhle soubor nejmenuje", "-"),
    "helpers": (PORT, "rozpad podle 5.14, ne přenos jedna ku jedné", "5.14"),
    "services": (OPEN, "kapitola 8 tenhle soubor nejmenuje", "-"),
    "views": (GONE, "backend přestává posílat HTML", "8.4"),
    "vendors": (OPEN, "kapitola 8 tenhle balík nejmenuje", "-"),
    "hooks": (OPEN, "kapitola 8 tenhle soubor nejmenuje", "-"),
    "i18n": (PORT, "překlady zůstávají, nově přes Accept-Language", "4.2, 8.1"),
    "config": (GONE, "nahrazuje konfigurace Laravelu", "8.4"),
}

RULES += [
    # Vrstva, která staví metadata odpovědi. Forge a Grid kapitola 8.4 posílá
    # do app/Ui/, tyhle jmenovitě neuvádí - a přitom patří k nim.
    ("libraries", "Filter_form.php", REWRITE, "do app/Ui/, ale novou implementací — uložené dotazy nahrazuje grid_views", "8.5, 5.2.4"),
    ("libraries", "Filter.php", GONE, "deklarace filtrovaného sloupce → app/Ui/ vedle Forge a Grid", "8.5, 5.2"),
    ("libraries", "Selector.php", GONE, "volba počtu řádků je metadata gridu → app/Ui/", "8.5, 5.2"),
    ("libraries", "Headline.php", GONE, "nadpis stránky je metadata odpovědi → app/Ui/", "8.5, 5.2"),
    ("libraries", "Menu_builder.php", REWRITE, "zaniká třída, ne odpovědnost — menu dál chodí jako metadata, nově z app/Ui/", "8.5, 5.2"),
    ("libraries", "Path.php", GONE, "nahrazuje routing Laravelu; volá ho 45 souborů, takže je to práce rozprostřená do portu", "8.5"),
    ("libraries", "MY_ORM.php", GONE, "nahrazuje Eloquent", "3.4, 8.4"),
    ("libraries", "Time_Activity_Rule.php", PORT, "doménová logika prací a výkazů", "8.1"),
    ("libraries", "Bank_Account_Settings.php", PORT, "doménová logika financí", "8.1"),
    ("libraries", "bank_account_settings/", PORT, "doménová logika financí", "8.1"),
    ("libraries", "Variable_Key_Generator.php", PORT, "variabilní symboly zůstávají", "8.1"),
    ("libraries", "variable_key_generators/", PORT, "variabilní symboly zůstávají", "8.1"),
    ("core", "bootstrap.php", GONE, "bootstrap frameworku", "8.4"),
    ("hooks", "site_lang.php", GONE, "jazyk přes Accept-Language", "4.2"),
    ("hooks", "err404.php", GONE, "chyby řeší framework", "8.4"),
]
