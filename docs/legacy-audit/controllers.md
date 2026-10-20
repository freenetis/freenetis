# controllers

103 souborů, 104357 řádků. Verdikty a jejich význam popisuje [README](README.md).

| soubor | řádků | verdikt | proč | zdroj |
| --- | ---: | --- | --- | --- |
| `office.php` <br><sub>akce: genericky OK 6, hotovo 1</sub> | 1443 | **podmíněně** | projít proti keys, zbytek zahodit | 8.1 |
| `connection_requests.php` <br><sub>akce: genericky OK 5, hotovo 1</sub> | 1226 | **podmíněně** | jen pokud nebude moc práce | 8.1 |
| `export.php` <br><sub>akce: genericky OK 2, mimo 3</sub> | 1014 | **podmíněně** | zůstává CSV a vCard, exporty faktur se ruší | 8.1, 8.2 |
| `api_accounts.php` <br><sub>akce: genericky OK 5</sub> | 900 | **podmíněně** | účty zůstávají, správa po vyčištění | 8.1, 8.3 |
| `registration.php` <br><sub>akce: chybi 1, hotovo 1</sub> | 422 | **podmíněně** | self_registration je v produkci vypnuté | 8.1 |
| `api.php` | 338 | **podmíněně** | portovat po vyčištění | 8.1 |
| `filter_queries.php` <br><sub>akce: genericky OK 2</sub> | 300 | **podmíněně** | nahrazuje grid_views, data se převedou | 8.1, 5.2.4 |
| `tools.php` <br><sub>akce: chybi 3</sub> | 120 | **podmíněně** | ssh a whois se ruší; co zbyde z tools/index, musí někdo říct | 8.2 |
| `stats.php` <br><sub>akce: chybi 4</sub> | 630 | **přepsat** | dnes Google Charts | 8.1 |
| `network_map.php` <br><sub>akce: chybi 1</sub> | 134 | **přepsat** | přepsat na Leaflet | 8.1 |
| `phone_invoices.php` <br><sub>akce: genericky OK 3, nedostatecne 3</sub> | 1972 | **zahodit** | modul se ruší | 8.2 |
| `traffic.php` <br><sub>akce: genericky OK 2, hotovo 1, nedostatecne 1</sub> | 1138 | **zahodit** | ulogd se ruší, data se nepřenáší | 8.2 |
| `aro_groups.php` <br><sub>akce: chybi 1, genericky OK 4, hotovo 1</sub> | 734 | **zahodit** | nahrazuje spatie + Policies | 8.2, 5.5 |
| `acl.php` <br><sub>akce: genericky OK 4</sub> | 618 | **zahodit** | nahrazuje spatie + Policies | 8.2, 5.5 |
| `private_phone_contacts.php` <br><sub>akce: chybi 1, genericky OK 2</sub> | 616 | **zahodit** | modul se ruší | 8.2 |
| `phone_operators.php` <br><sub>akce: genericky OK 3</sub> | 489 | **zahodit** | modul se ruší | 8.2 |
| `eon.php` <br><sub>akce: chybi 1</sub> | 106 | **zahodit** | token vypršel 2022 | 8.2 |
| `json.php` | 5417 | **zaniká** | nahrazuje /app/v1 | 8.4 |
| `scheduler.php` | 2323 | **zaniká** | nahrazuje scheduler Laravelu | 8.4, 5.6 |
| `js.php` | 819 | **zaniká** | legacy JS mizí s frontendem | 8.4 |
| `installation.php` <br><sub>akce: mimo 2</sub> | 502 | **zaniká** | nahrazuje /install/status a freenetis:install | 8.4, 5.9 |
| `setup_config.php` <br><sub>akce: mimo 3</sub> | 421 | **zaniká** | nahrazuje .env a nastavení | 8.4, 5.9 |
| `unit_tester.php` | 417 | **zaniká** | nahrazuje Pest | 8.4, 5.10 |
| `frontend.php` | 215 | **zaniká** | most pro dnešní frontend; v nové verzi je /app/v1 | 4.1 |
| `languages.php` <br><sub>akce: mimo 1</sub> | 73 | **zaniká** | jazyk přes Accept-Language | 8.4, 4.2 |
| `errors.php` | 33 | **zaniká** | chybové stránky řeší framework | 8.4 |
| `index.html` | 15 | **zaniká** | zástupný soubor | - |
| `devices.php` <br><sub>akce: chybi 1, genericky OK 14, hotovo 3, nedostatecne 1</sub> | 6883 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `members.php` <br><sub>akce: genericky OK 12, hotovo 1</sub> | 5510 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `ticket_system.php` <br><sub>akce: chybi 2, genericky OK 10, hotovo 2</sub> | 4473 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `settings.php` <br><sub>akce: hotovo 17</sub> | 3699 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `work_reports.php` <br><sub>akce: genericky OK 6, hotovo 6</sub> | 3569 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `ifaces.php` <br><sub>akce: genericky OK 2, hotovo 3</sub> | 3102 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `transfers.php` <br><sub>akce: genericky OK 10, hotovo 2</sub> | 2535 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `address_points.php` <br><sub>akce: genericky OK 7, hotovo 1</sub> | 2083 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `works.php` <br><sub>akce: genericky OK 3, hotovo 2</sub> | 2013 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `notifications.php` <br><sub>akce: genericky OK 6</sub> | 1840 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `invoices.php` <br><sub>akce: genericky OK 7</sub> | 1827 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `requests.php` <br><sub>akce: genericky OK 3, hotovo 2</sub> | 1747 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `bank_transfers.php` <br><sub>akce: genericky OK 6, hotovo 2</sub> | 1507 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `users.php` <br><sub>akce: genericky OK 6, hotovo 4</sub> | 1475 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `file_categories.php` <br><sub>akce: chybi 1, genericky OK 8</sub> | 1449 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `subnets.php` <br><sub>akce: chybi 1, genericky OK 3, hotovo 1</sub> | 1381 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `device_templates.php` <br><sub>akce: genericky OK 5</sub> | 1336 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `files.php` <br><sub>akce: genericky OK 7</sub> | 1272 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `dns.php` <br><sub>akce: genericky OK 4</sub> | 1233 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `keys.php` <br><sub>akce: genericky OK 5, hotovo 1</sub> | 1195 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `messages.php` <br><sub>akce: genericky OK 5</sub> | 1183 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `ip_addresses.php` <br><sub>akce: genericky OK 3, hotovo 1</sub> | 1176 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `clouds.php` <br><sub>akce: genericky OK 5, hotovo 1</sub> | 1047 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `contacts.php` <br><sub>akce: genericky OK 2, hotovo 1, nedostatecne 1</sub> | 1027 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `members_fees.php` <br><sub>akce: genericky OK 3</sub> | 956 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `votes.php` <br><sub>akce: genericky OK 2</sub> | 939 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `links.php` <br><sub>akce: genericky OK 3, hotovo 1</sub> | 934 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `speed_groups.php` <br><sub>akce: genericky OK 5</sub> | 886 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `streets.php` <br><sub>akce: genericky OK 5</sub> | 880 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `towns.php` <br><sub>akce: genericky OK 5</sub> | 856 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `mail.php` <br><sub>akce: hotovo 4</sub> | 828 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `accounts.php` <br><sub>akce: genericky OK 3</sub> | 823 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `comments.php` <br><sub>akce: genericky OK 3</sub> | 769 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `sms.php` <br><sub>akce: genericky OK 4</sub> | 753 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `approval_types.php` <br><sub>akce: genericky OK 4</sub> | 742 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `web_interface.php` | 720 | **port** | stroje, nově /machine/v1 | 5.4, 8.3 |
| `membership_interrupts.php` <br><sub>akce: genericky OK 3</sub> | 706 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `device_active_links.php` <br><sub>akce: genericky OK 4</sub> | 695 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `bank_accounts.php` <br><sub>akce: genericky OK 2, hotovo 1</sub> | 687 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `members_whitelists.php` <br><sub>akce: genericky OK 4</sub> | 659 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `membership_transfers.php` <br><sub>akce: genericky OK 3</sub> | 578 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `redirect.php` <br><sub>akce: genericky OK 3</sub> | 573 | **port** | captive portal zůstává, jako route s minimem middleware | P1, 8.1 |
| `email_queues.php` <br><sub>akce: genericky OK 2</sub> | 572 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `sequences.php` <br><sub>akce: genericky OK 4</sub> | 571 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `messages_auto_settings.php` <br><sub>akce: genericky OK 3</sub> | 551 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `vlans.php` <br><sub>akce: genericky OK 3, hotovo 1</sub> | 543 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `email.php` <br><sub>akce: genericky OK 2, nedostatecne 1</sub> | 534 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `import.php` <br><sub>akce: genericky OK 1</sub> | 531 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `approval_templates.php` <br><sub>akce: genericky OK 4</sub> | 507 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `address_points_contacts.php` <br><sub>akce: genericky OK 3</sub> | 506 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `fees.php` <br><sub>akce: genericky OK 3</sub> | 485 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `variable_symbols.php` <br><sub>akce: genericky OK 2, hotovo 1</sub> | 477 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `log_queues.php` <br><sub>akce: genericky OK 2</sub> | 474 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `monitoring.php` <br><sub>akce: genericky OK 1</sub> | 470 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `invoice_items.php` <br><sub>akce: genericky OK 3</sub> | 465 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `speed_classes.php` <br><sub>akce: genericky OK 3, hotovo 1</sub> | 430 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `allowed_subnets.php` <br><sub>akce: genericky OK 2</sub> | 423 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `user_favourite_pages.php` <br><sub>akce: genericky OK 2</sub> | 423 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `approval_template_items.php` <br><sub>akce: genericky OK 2</sub> | 417 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `device_admins.php` <br><sub>akce: genericky OK 3</sub> | 396 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `bank_accounts_auto_down_settings.php` <br><sub>akce: genericky OK 2</sub> | 393 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `bank_statements.php` <br><sub>akce: genericky OK 1, hotovo 1</sub> | 376 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `device_logs.php` <br><sub>akce: genericky OK 2</sub> | 371 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `search.php` <br><sub>akce: hotovo 1, mimo 1</sub> | 369 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `logs.php` <br><sub>akce: genericky OK 3</sub> | 349 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `login.php` <br><sub>akce: hotovo 3</sub> | 348 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `enum_types.php` <br><sub>akce: genericky OK 3</sub> | 330 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `translations.php` <br><sub>akce: genericky OK 3</sub> | 318 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `dhcp_leases.php` <br><sub>akce: genericky OK 2</sub> | 302 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `forgotten_password.php` <br><sub>akce: hotovo 1</sub> | 266 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `mail_messages.php` <br><sub>akce: mimo 3</sub> | 265 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `users_keys.php` <br><sub>akce: genericky OK 2</sub> | 247 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `login_logs.php` <br><sub>akce: genericky OK 2</sub> | 237 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `device_engineers.php` <br><sub>akce: genericky OK 1</sub> | 189 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `allowed_subnets_counts.php` <br><sub>akce: genericky OK 1</sub> | 134 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
| `user_contacts.php` <br><sub>akce: genericky OK 1</sub> | 107 | **port** | doména zůstává, port po doménách | 8.1, fáze 5 |
