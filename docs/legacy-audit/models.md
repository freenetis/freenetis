# models

117 souborů, 37762 řádků. Verdikty a jejich význam popisuje [README](README.md).

| soubor | řádků | verdikt | proč | zdroj |
| --- | ---: | --- | --- | --- |
| `filter_query.php` | 111 | **podmíněně** | data se převedou do grid_views | 8.1, 5.2.4 |
| `members_traffic.php` | 828 | **zahodit** | ulogd se ruší | 8.2 |
| `aro_group.php` | 466 | **zahodit** | nahrazuje spatie | 8.2, 5.5 |
| `phone_invoice_user.php` | 462 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `monitor_host.php` | 360 | **zahodit** | monitoring_hosts se ruší, sonda je nová | 5.12 |
| `api_account_device.php` | 285 | **zahodit** | mobilní aplikace skončila | 8.2, 8.3 |
| `acl.php` | 282 | **zahodit** | nahrazuje spatie | 8.2, 5.5 |
| `groups_aro_map.php` | 232 | **zahodit** | nahrazuje spatie | 8.2, 5.5 |
| `ip_addresses_traffic.php` | 180 | **zahodit** | ulogd se ruší | 8.2 |
| `ulog2_ct.php` | 168 | **zahodit** | ulogd se ruší | 8.2 |
| `axo.php` | 143 | **zahodit** | nahrazuje spatie | 8.2, 5.5 |
| `invoice_template.php` | 129 | **zahodit** | šablony faktur se ruší (6 řádků dat) | 8.2 |
| `phone_call.php` | 125 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `phone_operator.php` | 125 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `phone_fixed_call.php` | 123 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `phone_sms_message.php` | 120 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `phone_invoice.php` | 117 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `aco.php` | 102 | **zahodit** | nahrazuje spatie | 8.2, 5.5 |
| `phone_roaming_sms_message.php` | 102 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `phone_connection.php` | 81 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `phone_pay.php` | 81 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `phone_vpn_call.php` | 80 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `private_users_contact.php` | 67 | **zahodit** | soukromé telefonní kontakty se ruší | 8.2 |
| `phone_operator_prefix.php` | 51 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `preprocessor.php` | 476 | **zaniká** | mechanika MY_Controller kvůli paměti; v Eloquentu je to eager loading, metody se rozpadnou do domén | 8.5, 3.4 |
| `config.php` | 126 | **zaniká** | nahrazuje typovaná settings třída | 8.4, 5.5 |
| `index.html` | 15 | **zaniká** | zástupný soubor | - |
| `device.php` | 2031 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `member.php` | 1962 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `ticket.php` | 1510 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `iface.php` | 1306 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `message.php` | 1289 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `user.php` | 1232 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `search.php` | 1090 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `ip_address.php` | 920 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `account.php` | 856 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `invoice.php` | 854 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `subnet.php` | 832 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `job_report.php` | 831 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `address_point.php` | 810 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `transfer.php` | 772 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `file_category.php` | 694 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `job.php` | 633 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `vote.php` | 596 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `bank_transfer.php` | 591 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `link.php` | 491 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `email_queue.php` | 487 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `file.php` | 466 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `log_queue.php` | 384 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `request.php` | 373 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `speed_group.php` | 372 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `fee.php` | 359 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `contact.php` | 358 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `device_admin.php` | 311 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `key.php` | 308 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `approval_template_item.php` | 306 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `users_contacts.php` | 306 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `watcher.php` | 304 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `connection_request.php` | 283 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `bank_account.php` | 278 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `log.php` | 256 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `tickets_reminder.php` | 250 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `town.php` | 248 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `device_active_link.php` | 246 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `mail_message.php` | 242 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `sms_message.php` | 239 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `sequence.php` | 237 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `enum_type.php` | 228 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `cloud.php` | 227 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `dhcp_lease.php` | 226 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `api_account_log.php` | 224 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `members_whitelist.php` | 207 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `user_favourite_pages.php` | 206 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `login_log.php` | 204 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `country.php` | 195 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `membership_interrupt.php` | 195 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `vlan.php` | 194 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `street.php` | 185 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `dns_zone.php` | 184 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `members_fee.php` | 181 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `membership_transfer.php` | 174 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `api_account.php` | 168 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `dns_record.php` | 165 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `material.php` | 162 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `account_attribute.php` | 157 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `approval_type.php` | 147 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `speed_class.php` | 147 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `ifaces_vlan.php` | 142 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `allowed_subnet.php` | 139 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `tickets_comment.php` | 139 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `tickets_change.php` | 134 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `variable_symbol.php` | 134 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `job_report_material.php` | 131 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `dns_zones_map.php` | 130 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `bank_statement.php` | 125 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `messages_ip_addresses.php` | 124 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `key_borrowing.php` | 120 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `approval_template.php` | 106 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `device_engineer.php` | 103 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `files_permission.php` | 92 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `device_template.php` | 90 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `subnets_owner.php` | 84 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `file_categories_permission.php` | 80 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `local_subnet.php` | 79 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `invoice_item.php` | 74 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `comment.php` | 73 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `address_points_contact.php` | 72 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `messages_automatical_activation.php` | 67 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `bank_accounts_automatical_download.php` | 65 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `ifaces_relationship.php` | 60 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `comments_thread.php` | 57 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `users_key.php` | 54 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `translation.php` | 47 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `tickets_changes_detail.php` | 32 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `members_domicile.php` | 29 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `allowed_subnets_count.php` | 28 | **port** | port do Eloquentu | 3.4, fáze 3 |
| `enum_type_name.php` | 26 | **port** | port do Eloquentu | 3.4, fáze 3 |
