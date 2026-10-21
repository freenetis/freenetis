# Katalog callbacků (F2.6)

**Generovaný soubor — needitovat ručně.** Vzniká příkazem:

```bash
python3 docs/contract/build.py
```

Grid posílá callback jako **jméno**, které frontend rozřeší ve svém registru. Kontraktové schéma o něm ví jen to, že je to řetězec, takže překlep v něm projde až do prohlížeče. Katalog je proto PHP enum `app/Ui/Callbacks/CallbackName.php`.

## Žádný zdroj nezná všechna jména

| zdroj | jmen |
| --- | ---: |
| `application/helpers/callback.php` | 165 |
| `frontend/components/helpers/callbacks/index.ts` | 137 |
| volání `->callback('…')` ve staré verzi | 141 |
| **dohromady** | **168** |

Rozdíly nejsou nepřesnost zdrojů, ale odpovědi na různé otázky: helper říká, co se umí vykreslit, volání v controllerech, co se opravdu používá, a registr frontendu, co umí nakreslit prohlížeč.

## Kdo buňku vykresluje

| vykresluje | jmen |
| --- | ---: |
| frontend | 124 |
| backend | 13 |
| nikdo | 1 |
| zahozeno | 23 |
| není callback | 7 |

`backend` znamená, že řádek sám o sobě na vykreslení nestačí — buňka potřebuje dotaz navíc, relaci nebo vlastní formulářový prvek. Odpověď ji nese už vykreslenou a pole má `applied_callback: true` (`callback::is_backend_callback()`).

`nikdo` je **nález, ne kategorie k portu**: grid takové jméno pojmenuje, ale `callback::is_backend_callback()` ho mezi serverové neřadí a registr frontendu ho nezná. Buňka se ve staré verzi vykreslí syrová. Do enumu se nedostane — port toho gridu rozhodne, jestli callback vzniká na frontendu, nebo zmizí.

## Katalog

| jméno | vykresluje | stará verze | používá grid | frontend | proč |
| --- | --- | :---: | :---: | :---: | --- |
| `aco_count_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `aco_value_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `active_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `additional_contacts_type_callback` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `address_point` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `address_point_member_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `amount_after_transfer_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `amount_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `api_account_log_type` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `aro_groups_count_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `autobackup_type_state` | zahozeno | ✓ | ✓ | ✓ | modul zálohování přes rozhraní se ruší |
| `axo_count_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `axodoc` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `balance_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `bank_account_type` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `barcode` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `bitrate_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `boolean` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `cancel_redirection_of_member` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `cidr_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `comment_html` | není callback | — | — | ✓ | vykresluje výstup `comments_field`, grid ji nepojmenuje |
| `comment_to_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `comments_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `connected_to_device` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `connection_request_state_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `count_field` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `date` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `date_range` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `datetime` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `datetime_diff` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `device_active_link_url_prepare` | není callback | ✓ | — | — | staví URL pro `device_active_links` |
| `device_active_links` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `device_connected_to_device` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `device_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `device_monitoring_state` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `devices_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `dhcp_servers_last_access_diff_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `dns_servers_last_access_diff_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `dns_zone_link_field` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `dns_zone_records_field` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `email_communication` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `email_from_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `email_state_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `email_subject_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `email_to_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `enabled_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `fees_name_field` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `file_category` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `filesize_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `get_comment_ap` | není callback | ✓ | — | — | čte komentář adresního bodu pro `comments_field` |
| `get_comment_user` | není callback | ✓ | — | — | čte komentář uživatele pro `comments_field` |
| `gps_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `hash_field` | frontend | ✓ | — | ✓ | frontend ho umí vykreslit |
| `iface_type_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `invoice_type_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `ip_address_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `is_backend_callback` | není callback | ✓ | — | — | rozhoduje, kdo callback vykreslí |
| `items_count_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `job_report_hours` | frontend | ✓ | — | ✓ | frontend ho umí vykreslit |
| `key_availability` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `kilometer_field` | frontend | ✓ | — | ✓ | frontend ho umí vykreslit |
| `latency_field` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `limited_text` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `link_item_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `link_medium_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `link_medium_icon_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `list_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `log_action_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `log_queues_state_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `log_queues_type_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `mail_from_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `mail_subject_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `mail_time_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `mail_to_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `material_field` | frontend | ✓ | — | ✓ | frontend ho umí vykreslit |
| `material_quantity` | frontend | ✓ | — | ✓ | frontend ho umí vykreslit |
| `member_approve_avaiable` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `member_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `member_field_with_id` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `member_type_field` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `members_traffic_avg_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `message_activate_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `message_auto_setting_attribute` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `message_auto_setting_type` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `message_deactivate_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `message_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `message_preview_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `message_self_cancel_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `message_type_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `money` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `monitor_state_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `month_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `networkSize` | není callback | — | — | ✓ | pomocná funkce registru, grid ji nepojmenuje |
| `not_empty` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `notification_form_field` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `number` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `numberFormat` | není callback | — | — | ✓ | pomocná funkce registru, grid ji nepojmenuje |
| `number_times` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `object_log_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `order_number_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `partner_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `percent` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `percent2` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `permission_edit` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `phone_invoice_private_field_locked` | zahozeno | ✓ | ✓ | ✓ | telefonní faktury se ruší |
| `phone_invoice_user_state` | zahozeno | ✓ | ✓ | ✓ | telefonní faktury se ruší |
| `phone_invoice_user_state2` | zahozeno | ✓ | ✓ | ✓ | telefonní faktury se ruší |
| `phone_number_field` | zahozeno | ✓ | ✓ | — | telefonní faktury se ruší |
| `phone_period_field` | zahozeno | ✓ | ✓ | ✓ | telefonní faktury se ruší |
| `phone_private_checkbox` | zahozeno | ✓ | ✓ | — | telefonní faktury se ruší |
| `port_mode_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `port_vlan_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `ports_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `price_vat_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `rate_field` | nikdo | ✓ | ✓ | — | grid ho pojmenuje, frontend ho nezná a server ho nevykresluje |
| `redirect_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `redirection_preview_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `registration_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `relative_datetime_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `reminder_protected_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `reminder_state_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `reminder_time_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `report_field` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `request_type` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `round` | backend | ✓ | ✓ | ✓ | řádek sám o sobě na vykreslení nestačí |
| `sequence_type_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `sms_receiver_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `sms_sender_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `sms_state_field` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `sms_type_field` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `speed_class_ceil_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `speed_class_rate_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `ticket_agreed_date_field` | frontend | ✓ | — | ✓ | frontend ho umí vykreslit |
| `ticket_comment_title` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `ticket_last_change_datetime` | frontend | ✓ | — | ✓ | frontend ho umí vykreslit |
| `ticket_member_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `ticket_priority_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `ticket_state_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `ticket_type_field` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `ticket_type_title_field` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `ticket_upper_limit_datetime` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `traffic_download_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `traffic_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `traffic_upload_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `transfer_link` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `ulogd_ip_address_field` | zahozeno | ✓ | ✓ | ✓ | modul `ulogd` se ruší |
| `ulogd_member_field` | zahozeno | ✓ | ✓ | ✓ | modul `ulogd` se ruší |
| `ulogd_order_number_field` | zahozeno | ✓ | ✓ | ✓ | modul `ulogd` se ruší |
| `ulogd_traffic_field` | zahozeno | ✓ | ✓ | ✓ | modul `ulogd` se ruší |
| `used_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `user` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `user_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `user_id_log_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `value_log_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `verified_contact` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `vlans_field` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `vote` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `vote_state_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `votes_of_voter` | backend | ✓ | ✓ | — | řádek sám o sobě na vykreslení nestačí |
| `week_field` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `whitelisted_field` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `wireless_link_norm` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `wireless_mode` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `wireless_segment_frequence` | zahozeno | ✓ | — | — | žádný grid ho nepojmenuje a frontend ho nezná |
| `work_approved` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `work_report_rating` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
| `work_report_state` | frontend | ✓ | — | ✓ | frontend ho umí vykreslit |
| `work_report_type` | frontend | ✓ | ✓ | ✓ | frontend ho umí vykreslit |
