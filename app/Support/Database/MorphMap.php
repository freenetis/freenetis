<?php

declare(strict_types=1);

namespace App\Support\Database;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Activity;
use App\Models\AddressPoint;
use App\Models\Affiliation;
use App\Models\AllowedSubnet;
use App\Models\AllowedSubnetsCount;
use App\Models\ApiAccount;
use App\Models\ApiAccountLog;
use App\Models\ApprovalTemplate;
use App\Models\ApprovalTemplateItem;
use App\Models\ApprovalType;
use App\Models\BankAccount;
use App\Models\BankAccountsAutomaticalDownload;
use App\Models\BankStatement;
use App\Models\BankTransfer;
use App\Models\Cloud;
use App\Models\Comment;
use App\Models\CommentsThread;
use App\Models\ConnectionRequest;
use App\Models\Contact;
use App\Models\Country;
use App\Models\Device;
use App\Models\DeviceActiveLink;
use App\Models\DeviceAdmin;
use App\Models\DeviceEngineer;
use App\Models\DeviceTemplate;
use App\Models\DhcpLease;
use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Models\EmailQueue;
use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\Fee;
use App\Models\File;
use App\Models\FileCategory;
use App\Models\Iface;
use App\Models\IfacesRelationship;
use App\Models\IfacesVlan;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\IpAddress;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\JobReportMaterial;
use App\Models\Key;
use App\Models\KeyBorrowing;
use App\Models\Link;
use App\Models\LocalSubnet;
use App\Models\LoginLog;
use App\Models\LogQueue;
use App\Models\MailMessage;
use App\Models\Material;
use App\Models\Member;
use App\Models\MembersDomicile;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;
use App\Models\MembershipTransfer;
use App\Models\MembersWhitelist;
use App\Models\Message;
use App\Models\MessageIpAddress;
use App\Models\MessagesAutomaticalActivation;
use App\Models\MonitorHost;
use App\Models\Operator;
use App\Models\OperatorDefaultFee;
use App\Models\PrivateUsersContact;
use App\Models\Request;
use App\Models\Sequence;
use App\Models\SmsMessage;
use App\Models\SpeedClass;
use App\Models\SpeedGroup;
use App\Models\Street;
use App\Models\Subnet;
use App\Models\SubnetsOwner;
use App\Models\TableColumnChoice;
use App\Models\TableView;
use App\Models\TableViewDefault;
use App\Models\Tenant;
use App\Models\TenantType;
use App\Models\Ticket;
use App\Models\TicketsChange;
use App\Models\TicketsChangesDetail;
use App\Models\TicketsComment;
use App\Models\TicketsReminder;
use App\Models\Town;
use App\Models\Transfer;
use App\Models\Translation;
use App\Models\User;
use App\Models\UserDashboard;
use App\Models\UserFavouritePage;
use App\Models\UsersKey;
use App\Models\VariableSymbol;
use App\Models\Vlan;
use App\Models\Vote;
use App\Models\Watcher;
use Illuminate\Database\Eloquent\Model;

/**
 * The name of every model in polymorphic columns is its table: legacy `logs.table_name` names records the same way,
 * and a class name never reaches the data. `Relation::enforceMorphMap()` refuses a model missing here.
 */
final class MorphMap
{
    /** @var array<string, class-string<Model>> */
    public const array MODELS = [
        'account_attributes' => AccountAttribute::class,
        'accounts' => Account::class,
        'address_points' => AddressPoint::class,
        'affiliations' => Affiliation::class,
        'allowed_subnets' => AllowedSubnet::class,
        'allowed_subnets_counts' => AllowedSubnetsCount::class,
        'api_account_logs' => ApiAccountLog::class,
        'api_accounts' => ApiAccount::class,
        'approval_template_items' => ApprovalTemplateItem::class,
        'approval_templates' => ApprovalTemplate::class,
        'approval_types' => ApprovalType::class,
        'bank_accounts' => BankAccount::class,
        'bank_accounts_automatical_downloads' => BankAccountsAutomaticalDownload::class,
        'bank_statements' => BankStatement::class,
        'bank_transfers' => BankTransfer::class,
        'clouds' => Cloud::class,
        'comments' => Comment::class,
        'comments_threads' => CommentsThread::class,
        'connection_requests' => ConnectionRequest::class,
        'contacts' => Contact::class,
        'countries' => Country::class,
        'device_active_links' => DeviceActiveLink::class,
        'device_admins' => DeviceAdmin::class,
        'device_engineers' => DeviceEngineer::class,
        'device_templates' => DeviceTemplate::class,
        'devices' => Device::class,
        'dhcp_leases' => DhcpLease::class,
        'dns_records' => DnsRecord::class,
        'dns_zones' => DnsZone::class,
        'email_queues' => EmailQueue::class,
        'enum_type_names' => EnumTypeName::class,
        'enum_types' => EnumType::class,
        'fees' => Fee::class,
        'file_categories' => FileCategory::class,
        'files' => File::class,
        'ifaces' => Iface::class,
        'ifaces_relationships' => IfacesRelationship::class,
        'ifaces_vlans' => IfacesVlan::class,
        'invoice_items' => InvoiceItem::class,
        'invoices' => Invoice::class,
        'ip_addresses' => IpAddress::class,
        'job_report_materials' => JobReportMaterial::class,
        'job_reports' => JobReport::class,
        'jobs' => Job::class,
        'key_borrowings' => KeyBorrowing::class,
        'keys' => Key::class,
        'links' => Link::class,
        'local_subnets' => LocalSubnet::class,
        'log_queues' => LogQueue::class,
        'login_logs' => LoginLog::class,
        'mail_messages' => MailMessage::class,
        'materials' => Material::class,
        'members' => Member::class,
        'members_domiciles' => MembersDomicile::class,
        'members_fees' => MembersFee::class,
        'members_whitelists' => MembersWhitelist::class,
        'membership_interrupts' => MembershipInterrupt::class,
        'membership_transfers' => MembershipTransfer::class,
        'messages' => Message::class,
        'messages_automatical_activations' => MessagesAutomaticalActivation::class,
        'messages_ip_addresses' => MessageIpAddress::class,
        'monitor_hosts' => MonitorHost::class,
        'operator_default_fees' => OperatorDefaultFee::class,
        'operators' => Operator::class,
        'private_users_contacts' => PrivateUsersContact::class,
        'requests' => Request::class,
        'sequences' => Sequence::class,
        'sms_messages' => SmsMessage::class,
        'speed_classes' => SpeedClass::class,
        'speed_groups' => SpeedGroup::class,
        'streets' => Street::class,
        'subnets' => Subnet::class,
        'subnets_owners' => SubnetsOwner::class,
        'table_column_choices' => TableColumnChoice::class,
        'table_view_defaults' => TableViewDefault::class,
        'table_views' => TableView::class,
        'tenant_types' => TenantType::class,
        'tenants' => Tenant::class,
        'tickets' => Ticket::class,
        'tickets_changes' => TicketsChange::class,
        'tickets_changes_details' => TicketsChangesDetail::class,
        'tickets_comments' => TicketsComment::class,
        'tickets_reminders' => TicketsReminder::class,
        'towns' => Town::class,
        'transfers' => Transfer::class,
        'translations' => Translation::class,
        'user_dashboards' => UserDashboard::class,
        'user_favourite_pages' => UserFavouritePage::class,
        'users' => User::class,
        'users_keys' => UsersKey::class,
        'variable_symbols' => VariableSymbol::class,
        'vlans' => Vlan::class,
        'votes' => Vote::class,
        'watchers' => Watcher::class,
        'activity_log' => Activity::class,
    ];
}
