<?php

declare(strict_types=1);

namespace App\Ui\Callbacks;

/**
 * Jména callbacků, která smí grid pojmenovat.
 *
 * Generováno `python3 docs/contract/build.py` — needitovat ručně.
 * Katalog i důvody jsou v `docs/contract/callbacks.md`.
 */
enum CallbackName: string
{
    case AcoCountField = 'aco_count_field';
    case AcoValueField = 'aco_value_field';
    case ActiveField = 'active_field';
    case AdditionalContactsTypeCallback = 'additional_contacts_type_callback';
    case AddressPoint = 'address_point';
    case AddressPointMemberField = 'address_point_member_field';
    case AmountAfterTransferField = 'amount_after_transfer_field';
    case AmountField = 'amount_field';
    case ApiAccountLogType = 'api_account_log_type';
    case AroGroupsCountField = 'aro_groups_count_field';
    case AxoCountField = 'axo_count_field';
    case Axodoc = 'axodoc';
    case BalanceField = 'balance_field';
    case BankAccountType = 'bank_account_type';
    case Barcode = 'barcode';
    case BitrateField = 'bitrate_field';
    case Boolean = 'boolean';
    case CancelRedirectionOfMember = 'cancel_redirection_of_member';
    case CidrField = 'cidr_field';
    case CommentToField = 'comment_to_field';
    case CommentsField = 'comments_field';
    case ConnectedToDevice = 'connected_to_device';
    case ConnectionRequestStateField = 'connection_request_state_field';
    case DateRange = 'date_range';
    case Datetime = 'datetime';
    case DatetimeDiff = 'datetime_diff';
    case DeviceActiveLinks = 'device_active_links';
    case DeviceConnectedToDevice = 'device_connected_to_device';
    case DeviceField = 'device_field';
    case DevicesField = 'devices_field';
    case DhcpServersLastAccessDiffField = 'dhcp_servers_last_access_diff_field';
    case DnsServersLastAccessDiffField = 'dns_servers_last_access_diff_field';
    case DnsZoneLinkField = 'dns_zone_link_field';
    case DnsZoneRecordsField = 'dns_zone_records_field';
    case EmailFromField = 'email_from_field';
    case EmailStateField = 'email_state_field';
    case EmailSubjectField = 'email_subject_field';
    case EmailToField = 'email_to_field';
    case EnabledField = 'enabled_field';
    case FeesNameField = 'fees_name_field';
    case FileCategory = 'file_category';
    case FilesizeField = 'filesize_field';
    case GpsField = 'gps_field';
    case HashField = 'hash_field';
    case IfaceTypeField = 'iface_type_field';
    case InvoiceTypeField = 'invoice_type_field';
    case IpAddressField = 'ip_address_field';
    case ItemsCountField = 'items_count_field';
    case JobReportHours = 'job_report_hours';
    case KeyAvailability = 'key_availability';
    case KilometerField = 'kilometer_field';
    case LimitedText = 'limited_text';
    case LinkItemField = 'link_item_field';
    case LinkMediumField = 'link_medium_field';
    case LinkMediumIconField = 'link_medium_icon_field';
    case ListField = 'list_field';
    case LogActionField = 'log_action_field';
    case LogQueuesStateField = 'log_queues_state_field';
    case LogQueuesTypeField = 'log_queues_type_field';
    case MailFromField = 'mail_from_field';
    case MailSubjectField = 'mail_subject_field';
    case MailTimeField = 'mail_time_field';
    case MailToField = 'mail_to_field';
    case MaterialField = 'material_field';
    case MaterialQuantity = 'material_quantity';
    case MemberApproveAvaiable = 'member_approve_avaiable';
    case MemberField = 'member_field';
    case MemberFieldWithId = 'member_field_with_id';
    case MemberTypeField = 'member_type_field';
    case MembersTrafficAvgField = 'members_traffic_avg_field';
    case MessageActivateField = 'message_activate_field';
    case MessageAutoSettingAttribute = 'message_auto_setting_attribute';
    case MessageAutoSettingType = 'message_auto_setting_type';
    case MessageDeactivateField = 'message_deactivate_field';
    case MessageField = 'message_field';
    case MessagePreviewField = 'message_preview_field';
    case MessageSelfCancelField = 'message_self_cancel_field';
    case MessageTypeField = 'message_type_field';
    case Money = 'money';
    case MonitorStateField = 'monitor_state_field';
    case MonthField = 'month_field';
    case NotEmpty = 'not_empty';
    case NotificationFormField = 'notification_form_field';
    case NumberTimes = 'number_times';
    case ObjectLogField = 'object_log_field';
    case OrderNumberField = 'order_number_field';
    case PartnerField = 'partner_field';
    case Percent = 'percent';
    case Percent2 = 'percent2';
    case PermissionEdit = 'permission_edit';
    case PortModeField = 'port_mode_field';
    case PortVlanField = 'port_vlan_field';
    case PortsField = 'ports_field';
    case PriceVatField = 'price_vat_field';
    case RedirectField = 'redirect_field';
    case RedirectionPreviewField = 'redirection_preview_field';
    case RegistrationField = 'registration_field';
    case RelativeDatetimeField = 'relative_datetime_field';
    case ReminderProtectedField = 'reminder_protected_field';
    case ReminderStateField = 'reminder_state_field';
    case ReminderTimeField = 'reminder_time_field';
    case RequestType = 'request_type';
    case Round = 'round';
    case SequenceTypeField = 'sequence_type_field';
    case SmsReceiverField = 'sms_receiver_field';
    case SmsSenderField = 'sms_sender_field';
    case SmsStateField = 'sms_state_field';
    case SmsTypeField = 'sms_type_field';
    case SpeedClassCeilField = 'speed_class_ceil_field';
    case SpeedClassRateField = 'speed_class_rate_field';
    case TicketAgreedDateField = 'ticket_agreed_date_field';
    case TicketCommentTitle = 'ticket_comment_title';
    case TicketLastChangeDatetime = 'ticket_last_change_datetime';
    case TicketMemberField = 'ticket_member_field';
    case TicketPriorityField = 'ticket_priority_field';
    case TicketStateField = 'ticket_state_field';
    case TicketTypeField = 'ticket_type_field';
    case TrafficDownloadField = 'traffic_download_field';
    case TrafficField = 'traffic_field';
    case TrafficUploadField = 'traffic_upload_field';
    case TransferLink = 'transfer_link';
    case UsedField = 'used_field';
    case User = 'user';
    case UserField = 'user_field';
    case UserIdLogField = 'user_id_log_field';
    case ValueLogField = 'value_log_field';
    case VerifiedContact = 'verified_contact';
    case Vote = 'vote';
    case VoteStateField = 'vote_state_field';
    case VotesOfVoter = 'votes_of_voter';
    case WhitelistedField = 'whitelisted_field';
    case WirelessLinkNorm = 'wireless_link_norm';
    case WirelessMode = 'wireless_mode';
    case WorkApproved = 'work_approved';
    case WorkReportRating = 'work_report_rating';
    case WorkReportState = 'work_report_state';
    case WorkReportType = 'work_report_type';

    /**
     * Vykresluje ho server, ne frontend.
     *
     * Buňka, na kterou řádek sám nestačí: potřebuje dotaz navíc,
     * relaci nebo vlastní formulářový prvek. Odpověď takovou buňku
     * nese už vykreslenou a pole má `applied_callback: true`.
     */
    public function rendersOnBackend(): bool
    {
        return in_array($this, [
            self::AddressPoint,
            self::DeviceActiveLinks,
            self::DnsZoneLinkField,
            self::DnsZoneRecordsField,
            self::FeesNameField,
            self::MemberApproveAvaiable,
            self::MemberTypeField,
            self::NotificationFormField,
            self::Round,
            self::SmsStateField,
            self::SmsTypeField,
            self::TicketTypeField,
            self::VotesOfVoter,
        ], true);
    }
}
