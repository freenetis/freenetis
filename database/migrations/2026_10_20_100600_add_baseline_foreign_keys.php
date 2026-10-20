<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cizí klíče baseline — všechny naráz, až jsou všechny tabulky na světě.
 *
 * Stará verze jich měla 167 deklarovaných; baseline přidává šest, které
 * chyběly, a nepřebírá tři, které mířily na `aro_groups` (zaniká s přechodem
 * na spatie, 5.5). Osiřelé řádky neřeší schéma, ale `legacy:preflight`
 * se zápisem do `resolutions`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('streets', function (Blueprint $table): void {
            $table->foreign('town_id')->references('id')->on('towns')->nullOnDelete();
        });

        Schema::table('address_points', function (Blueprint $table): void {
            $table->foreign('country_id')->references('id')->on('countries')->cascadeOnDelete();
            $table->foreign('street_id')->references('id')->on('streets')->cascadeOnDelete();
            $table->foreign('town_id')->references('id')->on('towns')->cascadeOnDelete();
        });

        Schema::table('address_points_contacts', function (Blueprint $table): void {
            $table->foreign('address_point_id')->references('id')->on('address_points')->cascadeOnDelete();
            $table->foreign('contact_id')->references('id')->on('contacts')->cascadeOnDelete();
        });

        Schema::table('address_points_files', function (Blueprint $table): void {
            $table->foreign('address_point_id')->references('id')->on('address_points')->cascadeOnDelete();
            $table->foreign('file_id')->references('id')->on('files')->cascadeOnDelete();
        });

        Schema::table('contacts_countries', function (Blueprint $table): void {
            $table->foreign('contact_id')->references('id')->on('contacts')->cascadeOnDelete();
            $table->foreign('country_id')->references('id')->on('countries')->cascadeOnDelete();
        });

        Schema::table('members', function (Blueprint $table): void {
            $table->foreign('address_point_id')->references('id')->on('address_points');
            $table->foreign('sequence_id')->references('id')->on('sequences')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('members_domiciles', function (Blueprint $table): void {
            $table->foreign('address_point_id')->references('id')->on('address_points');
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
        });

        Schema::table('members_whitelists', function (Blueprint $table): void {
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('membership_interrupts', function (Blueprint $table): void {
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
            $table->foreign('members_fee_id')->references('id')->on('members_fees')->nullOnDelete();
        });

        Schema::table('membership_transfers', function (Blueprint $table): void {
            $table->foreign('from_member_id')->references('id')->on('members')->cascadeOnDelete();
            $table->foreign('to_member_id')->references('id')->on('members')->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
        });

        Schema::table('users_contacts', function (Blueprint $table): void {
            $table->foreign('contact_id')->references('id')->on('contacts')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('users_keys', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('private_users_contacts', function (Blueprint $table): void {
            $table->foreign('contact_id')->references('id')->on('contacts')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('user_favourite_pages', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('keys', function (Blueprint $table): void {
            $table->foreign('address_point_id')->references('id')->on('address_points');
            $table->foreign('sequence_id')->references('id')->on('sequences');
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::table('key_borrowings', function (Blueprint $table): void {
            $table->foreign('key_id')->references('id')->on('keys')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::table('accounts', function (Blueprint $table): void {
            $table->foreign('account_attribute_id')->references('id')->on('account_attributes');
            $table->foreign('comments_thread_id')->references('id')->on('comments_threads')->nullOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->nullOnDelete();
        });

        Schema::table('accounts_bank_accounts', function (Blueprint $table): void {
            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->foreign('bank_account_id')->references('id')->on('bank_accounts')->cascadeOnDelete();
        });

        Schema::table('bank_accounts', function (Blueprint $table): void {
            $table->foreign('member_id')->references('id')->on('members')->nullOnDelete();
        });

        Schema::table('bank_accounts_automatical_downloads', function (Blueprint $table): void {
            $table->foreign('bank_account_id')->references('id')->on('bank_accounts')->cascadeOnDelete();
        });

        Schema::table('bank_statements', function (Blueprint $table): void {
            $table->foreign('bank_account_id')->references('id')->on('bank_accounts');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('bank_transfers', function (Blueprint $table): void {
            $table->foreign('bank_statement_id')->references('id')->on('bank_statements')->nullOnDelete();
            $table->foreign('destination_id')->references('id')->on('bank_accounts')->nullOnDelete();
            $table->foreign('origin_id')->references('id')->on('bank_accounts')->nullOnDelete();
            $table->foreign('transfer_id')->references('id')->on('transfers')->nullOnDelete();
        });

        Schema::table('transfers', function (Blueprint $table): void {
            $table->foreign('destination_id')->references('id')->on('accounts')->nullOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->nullOnDelete();
            $table->foreign('origin_id')->references('id')->on('accounts')->nullOnDelete();
            $table->foreign('previous_transfer_id')->references('id')->on('transfers');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('variable_symbols', function (Blueprint $table): void {
            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
        });

        Schema::table('fees', function (Blueprint $table): void {
            $table->foreign('type_id')->references('id')->on('enum_types');
        });

        Schema::table('members_fees', function (Blueprint $table): void {
            $table->foreign('fee_id')->references('id')->on('fees')->cascadeOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
            $table->foreign('sequence_id')->references('id')->on('sequences')->cascadeOnDelete();
        });

        Schema::table('invoice_items', function (Blueprint $table): void {
            $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
        });

        Schema::table('clouds_subnets', function (Blueprint $table): void {
            $table->foreign('cloud_id')->references('id')->on('clouds')->cascadeOnDelete();
            $table->foreign('subnet_id')->references('id')->on('subnets')->cascadeOnDelete();
        });

        Schema::table('clouds_users', function (Blueprint $table): void {
            $table->foreign('cloud_id')->references('id')->on('clouds')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('devices', function (Blueprint $table): void {
            $table->foreign('address_point_id')->references('id')->on('address_points');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('device_admins', function (Blueprint $table): void {
            $table->foreign('device_id')->references('id')->on('devices')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('device_engineers', function (Blueprint $table): void {
            $table->foreign('device_id')->references('id')->on('devices')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('device_templates', function (Blueprint $table): void {
            $table->foreign('enum_type_id')->references('id')->on('enum_types')->cascadeOnDelete();
        });

        Schema::table('device_active_links_map', function (Blueprint $table): void {
            $table->foreign('device_active_link_id')->references('id')->on('device_active_links')->cascadeOnDelete();
            $table->foreign('device_id')->references('id')->on('devices');
        });

        Schema::table('ifaces', function (Blueprint $table): void {
            $table->foreign('device_id')->references('id')->on('devices')->cascadeOnDelete();
            $table->foreign('link_id')->references('id')->on('links')->nullOnDelete();
        });

        Schema::table('ifaces_relationships', function (Blueprint $table): void {
            $table->foreign('iface_id')->references('id')->on('ifaces')->cascadeOnDelete();
            $table->foreign('parent_iface_id')->references('id')->on('ifaces')->cascadeOnDelete();
        });

        Schema::table('ifaces_vlans', function (Blueprint $table): void {
            $table->foreign('iface_id')->references('id')->on('ifaces')->cascadeOnDelete();
            $table->foreign('vlan_id')->references('id')->on('vlans')->cascadeOnDelete();
        });

        Schema::table('subnets', function (Blueprint $table): void {
            $table->foreign('applicant_speed_class_id')->references('id')->on('speed_classes')->nullOnDelete();
            $table->foreign('regular_member_speed_class_id')->references('id')->on('speed_classes')->nullOnDelete();
            $table->foreign('speed_group_id')->references('id')->on('speed_groups')->nullOnDelete();
        });

        Schema::table('subnets_owners', function (Blueprint $table): void {
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
            $table->foreign('subnet_id')->references('id')->on('subnets')->cascadeOnDelete();
        });

        Schema::table('allowed_subnets', function (Blueprint $table): void {
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
            $table->foreign('subnet_id')->references('id')->on('subnets')->cascadeOnDelete();
        });

        Schema::table('allowed_subnets_counts', function (Blueprint $table): void {
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
        });

        Schema::table('ip_addresses', function (Blueprint $table): void {
            $table->foreign('iface_id')->references('id')->on('ifaces')->cascadeOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->nullOnDelete();
            $table->foreign('speed_class_id')->references('id')->on('speed_classes')->nullOnDelete();
            $table->foreign('speed_group_id')->references('id')->on('speed_groups')->nullOnDelete();
            $table->foreign('subnet_id')->references('id')->on('subnets')->cascadeOnDelete();
        });

        Schema::table('speed_groups', function (Blueprint $table): void {
            $table->foreign('speed_group_id')->references('id')->on('speed_groups')->nullOnDelete();
        });

        Schema::table('monitor_hosts', function (Blueprint $table): void {
            $table->foreign('device_id')->references('id')->on('devices')->cascadeOnDelete();
        });

        Schema::table('dhcp_leases', function (Blueprint $table): void {
            $table->foreign('device_id')->references('id')->on('devices')->cascadeOnDelete();
        });

        Schema::table('dns_zones', function (Blueprint $table): void {
            $table->foreign('ip_address_id')->references('id')->on('ip_addresses');
        });

        Schema::table('dns_records', function (Blueprint $table): void {
            $table->foreign('dns_zone_id')->references('id')->on('dns_zones')->cascadeOnDelete();
        });

        Schema::table('dns_zones_map', function (Blueprint $table): void {
            $table->foreign('dns_zone_id')->references('id')->on('dns_zones')->cascadeOnDelete();
            $table->foreign('ip_address_id')->references('id')->on('ip_addresses');
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->foreign('address_point_id')->references('id')->on('address_points');
            $table->foreign('email_queue_id')->references('id')->on('email_queues')->nullOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::table('tickets_changes', function (Blueprint $table): void {
            $table->foreign('ticket_id')->references('id')->on('tickets')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('tickets_changes_details', function (Blueprint $table): void {
            $table->foreign('tickets_change_id')->references('id')->on('tickets_changes')->cascadeOnDelete();
        });

        Schema::table('tickets_comments', function (Blueprint $table): void {
            $table->foreign('ticket_id')->references('id')->on('tickets')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('tickets_files', function (Blueprint $table): void {
            $table->foreign('file_id')->references('id')->on('files')->cascadeOnDelete();
            $table->foreign('ticket_id')->references('id')->on('tickets')->cascadeOnDelete();
        });

        Schema::table('tickets_reminders', function (Blueprint $table): void {
            $table->foreign('ticket_id')->references('id')->on('tickets');
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::table('tickets_users', function (Blueprint $table): void {
            $table->foreign('ticket_id')->references('id')->on('tickets')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('jobs', function (Blueprint $table): void {
            $table->foreign('added_by_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approval_template_id')->references('id')->on('approval_templates')->nullOnDelete();
            $table->foreign('comments_thread_id')->references('id')->on('comments_threads')->nullOnDelete();
            $table->foreign('job_report_id')->references('id')->on('job_reports')->cascadeOnDelete();
            $table->foreign('previous_rejected_work_id')->references('id')->on('jobs')->nullOnDelete();
            $table->foreign('ticket_id')->references('id')->on('tickets')->nullOnDelete();
            $table->foreign('transfer_id')->references('id')->on('transfers')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('job_reports', function (Blueprint $table): void {
            $table->foreign('added_by_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approval_template_id')->references('id')->on('approval_templates');
            $table->foreign('ticket_id')->references('id')->on('tickets');
            $table->foreign('transfer_id')->references('id')->on('transfers')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('job_report_materials', function (Blueprint $table): void {
            $table->foreign('added_by_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('job_report_id')->references('id')->on('job_reports');
            $table->foreign('last_edit_by_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('material_id')->references('id')->on('materials');
        });

        Schema::table('requests', function (Blueprint $table): void {
            $table->foreign('approval_template_id')->references('id')->on('approval_templates')->nullOnDelete();
            $table->foreign('comments_thread_id')->references('id')->on('comments')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('votes', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::table('approval_template_items', function (Blueprint $table): void {
            $table->foreign('approval_template_id')->references('id')->on('approval_templates')->nullOnDelete();
            $table->foreign('approval_type_id')->references('id')->on('approval_types')->cascadeOnDelete();
        });

        Schema::table('connection_requests', function (Blueprint $table): void {
            $table->foreign('added_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('comments_thread_id')->references('id')->on('comments_threads')->nullOnDelete();
            $table->foreign('decided_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('device_id')->references('id')->on('devices')->nullOnDelete();
            $table->foreign('device_template_id')->references('id')->on('device_templates')->nullOnDelete();
            $table->foreign('device_type_id')->references('id')->on('enum_types')->nullOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
            $table->foreign('subnet_id')->references('id')->on('subnets')->cascadeOnDelete();
        });

        Schema::table('messages_automatical_activations', function (Blueprint $table): void {
            $table->foreign('message_id')->references('id')->on('messages')->cascadeOnDelete();
        });

        Schema::table('messages_ip_addresses', function (Blueprint $table): void {
            $table->foreign('ip_address_id')->references('id')->on('ip_addresses')->cascadeOnDelete();
            $table->foreign('message_id')->references('id')->on('messages')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('email_queues', function (Blueprint $table): void {
            $table->foreign('prev_email_queue_id')->references('id')->on('email_queues')->nullOnDelete();
        });

        Schema::table('mail_messages', function (Blueprint $table): void {
            $table->foreign('from_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('to_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('sms_messages', function (Blueprint $table): void {
            $table->foreign('sms_message_id')->references('id')->on('sms_messages')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('comments', function (Blueprint $table): void {
            $table->foreign('comments_thread_id')->references('id')->on('comments_threads')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('files', function (Blueprint $table): void {
            $table->foreign('creator_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('email_queue_id')->references('id')->on('email_queues')->nullOnDelete();
            $table->foreign('file_category_id')->references('id')->on('file_categories')->cascadeOnDelete();
            $table->foreign('file_id')->references('id')->on('files');
        });

        Schema::table('files_permissions', function (Blueprint $table): void {
            $table->foreign('file_id')->references('id')->on('files')->cascadeOnDelete();
        });

        Schema::table('file_categories', function (Blueprint $table): void {
            $table->foreign('creator_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('file_category_id')->references('id')->on('file_categories')->cascadeOnDelete();
        });

        Schema::table('file_categories_permissions', function (Blueprint $table): void {
            $table->foreign('file_category_id')->references('id')->on('file_categories')->cascadeOnDelete();
        });

        Schema::table('logs', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::table('log_queues', function (Blueprint $table): void {
            $table->foreign('closed_by_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('comments_thread_id')->references('id')->on('comments_threads')->nullOnDelete();
        });

        Schema::table('login_logs', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('enum_types', function (Blueprint $table): void {
            $table->foreign('type_id')->references('id')->on('enum_type_names')->cascadeOnDelete();
        });

        Schema::table('api_accounts', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::table('api_account_logs', function (Blueprint $table): void {
            $table->foreign('api_account_id')->references('id')->on('api_accounts')->cascadeOnDelete();
            $table->foreign('responsible_user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('api_account_logs', function (Blueprint $table): void {
            $table->dropForeign(['api_account_id']);
            $table->dropForeign(['responsible_user_id']);
        });

        Schema::table('api_accounts', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });

        Schema::table('enum_types', function (Blueprint $table): void {
            $table->dropForeign(['type_id']);
        });

        Schema::table('login_logs', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });

        Schema::table('log_queues', function (Blueprint $table): void {
            $table->dropForeign(['closed_by_user_id']);
            $table->dropForeign(['comments_thread_id']);
        });

        Schema::table('logs', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });

        Schema::table('file_categories_permissions', function (Blueprint $table): void {
            $table->dropForeign(['file_category_id']);
        });

        Schema::table('file_categories', function (Blueprint $table): void {
            $table->dropForeign(['creator_id']);
            $table->dropForeign(['file_category_id']);
        });

        Schema::table('files_permissions', function (Blueprint $table): void {
            $table->dropForeign(['file_id']);
        });

        Schema::table('files', function (Blueprint $table): void {
            $table->dropForeign(['creator_id']);
            $table->dropForeign(['email_queue_id']);
            $table->dropForeign(['file_category_id']);
            $table->dropForeign(['file_id']);
        });

        Schema::table('comments', function (Blueprint $table): void {
            $table->dropForeign(['comments_thread_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('sms_messages', function (Blueprint $table): void {
            $table->dropForeign(['sms_message_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('mail_messages', function (Blueprint $table): void {
            $table->dropForeign(['from_id']);
            $table->dropForeign(['to_id']);
        });

        Schema::table('email_queues', function (Blueprint $table): void {
            $table->dropForeign(['prev_email_queue_id']);
        });

        Schema::table('messages_ip_addresses', function (Blueprint $table): void {
            $table->dropForeign(['ip_address_id']);
            $table->dropForeign(['message_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('messages_automatical_activations', function (Blueprint $table): void {
            $table->dropForeign(['message_id']);
        });

        Schema::table('connection_requests', function (Blueprint $table): void {
            $table->dropForeign(['added_user_id']);
            $table->dropForeign(['comments_thread_id']);
            $table->dropForeign(['decided_user_id']);
            $table->dropForeign(['device_id']);
            $table->dropForeign(['device_template_id']);
            $table->dropForeign(['device_type_id']);
            $table->dropForeign(['member_id']);
            $table->dropForeign(['subnet_id']);
        });

        Schema::table('approval_template_items', function (Blueprint $table): void {
            $table->dropForeign(['approval_template_id']);
            $table->dropForeign(['approval_type_id']);
        });

        Schema::table('votes', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });

        Schema::table('requests', function (Blueprint $table): void {
            $table->dropForeign(['approval_template_id']);
            $table->dropForeign(['comments_thread_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('job_report_materials', function (Blueprint $table): void {
            $table->dropForeign(['added_by_id']);
            $table->dropForeign(['job_report_id']);
            $table->dropForeign(['last_edit_by_id']);
            $table->dropForeign(['material_id']);
        });

        Schema::table('job_reports', function (Blueprint $table): void {
            $table->dropForeign(['added_by_id']);
            $table->dropForeign(['approval_template_id']);
            $table->dropForeign(['ticket_id']);
            $table->dropForeign(['transfer_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('jobs', function (Blueprint $table): void {
            $table->dropForeign(['added_by_id']);
            $table->dropForeign(['approval_template_id']);
            $table->dropForeign(['comments_thread_id']);
            $table->dropForeign(['job_report_id']);
            $table->dropForeign(['previous_rejected_work_id']);
            $table->dropForeign(['ticket_id']);
            $table->dropForeign(['transfer_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('tickets_users', function (Blueprint $table): void {
            $table->dropForeign(['ticket_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('tickets_reminders', function (Blueprint $table): void {
            $table->dropForeign(['ticket_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('tickets_files', function (Blueprint $table): void {
            $table->dropForeign(['file_id']);
            $table->dropForeign(['ticket_id']);
        });

        Schema::table('tickets_comments', function (Blueprint $table): void {
            $table->dropForeign(['ticket_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('tickets_changes_details', function (Blueprint $table): void {
            $table->dropForeign(['tickets_change_id']);
        });

        Schema::table('tickets_changes', function (Blueprint $table): void {
            $table->dropForeign(['ticket_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropForeign(['address_point_id']);
            $table->dropForeign(['email_queue_id']);
            $table->dropForeign(['member_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('dns_zones_map', function (Blueprint $table): void {
            $table->dropForeign(['dns_zone_id']);
            $table->dropForeign(['ip_address_id']);
        });

        Schema::table('dns_records', function (Blueprint $table): void {
            $table->dropForeign(['dns_zone_id']);
        });

        Schema::table('dns_zones', function (Blueprint $table): void {
            $table->dropForeign(['ip_address_id']);
        });

        Schema::table('dhcp_leases', function (Blueprint $table): void {
            $table->dropForeign(['device_id']);
        });

        Schema::table('monitor_hosts', function (Blueprint $table): void {
            $table->dropForeign(['device_id']);
        });

        Schema::table('speed_groups', function (Blueprint $table): void {
            $table->dropForeign(['speed_group_id']);
        });

        Schema::table('ip_addresses', function (Blueprint $table): void {
            $table->dropForeign(['iface_id']);
            $table->dropForeign(['member_id']);
            $table->dropForeign(['speed_class_id']);
            $table->dropForeign(['speed_group_id']);
            $table->dropForeign(['subnet_id']);
        });

        Schema::table('allowed_subnets_counts', function (Blueprint $table): void {
            $table->dropForeign(['member_id']);
        });

        Schema::table('allowed_subnets', function (Blueprint $table): void {
            $table->dropForeign(['member_id']);
            $table->dropForeign(['subnet_id']);
        });

        Schema::table('subnets_owners', function (Blueprint $table): void {
            $table->dropForeign(['member_id']);
            $table->dropForeign(['subnet_id']);
        });

        Schema::table('subnets', function (Blueprint $table): void {
            $table->dropForeign(['applicant_speed_class_id']);
            $table->dropForeign(['regular_member_speed_class_id']);
            $table->dropForeign(['speed_group_id']);
        });

        Schema::table('ifaces_vlans', function (Blueprint $table): void {
            $table->dropForeign(['iface_id']);
            $table->dropForeign(['vlan_id']);
        });

        Schema::table('ifaces_relationships', function (Blueprint $table): void {
            $table->dropForeign(['iface_id']);
            $table->dropForeign(['parent_iface_id']);
        });

        Schema::table('ifaces', function (Blueprint $table): void {
            $table->dropForeign(['device_id']);
            $table->dropForeign(['link_id']);
        });

        Schema::table('device_active_links_map', function (Blueprint $table): void {
            $table->dropForeign(['device_active_link_id']);
            $table->dropForeign(['device_id']);
        });

        Schema::table('device_templates', function (Blueprint $table): void {
            $table->dropForeign(['enum_type_id']);
        });

        Schema::table('device_engineers', function (Blueprint $table): void {
            $table->dropForeign(['device_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('device_admins', function (Blueprint $table): void {
            $table->dropForeign(['device_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('devices', function (Blueprint $table): void {
            $table->dropForeign(['address_point_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('clouds_users', function (Blueprint $table): void {
            $table->dropForeign(['cloud_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('clouds_subnets', function (Blueprint $table): void {
            $table->dropForeign(['cloud_id']);
            $table->dropForeign(['subnet_id']);
        });

        Schema::table('invoice_items', function (Blueprint $table): void {
            $table->dropForeign(['invoice_id']);
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropForeign(['member_id']);
            $table->dropForeign(['sequence_id']);
        });

        Schema::table('members_fees', function (Blueprint $table): void {
            $table->dropForeign(['fee_id']);
            $table->dropForeign(['member_id']);
        });

        Schema::table('fees', function (Blueprint $table): void {
            $table->dropForeign(['type_id']);
        });

        Schema::table('variable_symbols', function (Blueprint $table): void {
            $table->dropForeign(['account_id']);
        });

        Schema::table('transfers', function (Blueprint $table): void {
            $table->dropForeign(['destination_id']);
            $table->dropForeign(['member_id']);
            $table->dropForeign(['origin_id']);
            $table->dropForeign(['previous_transfer_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('bank_transfers', function (Blueprint $table): void {
            $table->dropForeign(['bank_statement_id']);
            $table->dropForeign(['destination_id']);
            $table->dropForeign(['origin_id']);
            $table->dropForeign(['transfer_id']);
        });

        Schema::table('bank_statements', function (Blueprint $table): void {
            $table->dropForeign(['bank_account_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('bank_accounts_automatical_downloads', function (Blueprint $table): void {
            $table->dropForeign(['bank_account_id']);
        });

        Schema::table('bank_accounts', function (Blueprint $table): void {
            $table->dropForeign(['member_id']);
        });

        Schema::table('accounts_bank_accounts', function (Blueprint $table): void {
            $table->dropForeign(['account_id']);
            $table->dropForeign(['bank_account_id']);
        });

        Schema::table('accounts', function (Blueprint $table): void {
            $table->dropForeign(['account_attribute_id']);
            $table->dropForeign(['comments_thread_id']);
            $table->dropForeign(['member_id']);
        });

        Schema::table('key_borrowings', function (Blueprint $table): void {
            $table->dropForeign(['key_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('keys', function (Blueprint $table): void {
            $table->dropForeign(['address_point_id']);
            $table->dropForeign(['sequence_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('user_favourite_pages', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });

        Schema::table('private_users_contacts', function (Blueprint $table): void {
            $table->dropForeign(['contact_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('users_keys', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });

        Schema::table('users_contacts', function (Blueprint $table): void {
            $table->dropForeign(['contact_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['member_id']);
        });

        Schema::table('membership_transfers', function (Blueprint $table): void {
            $table->dropForeign(['from_member_id']);
            $table->dropForeign(['to_member_id']);
        });

        Schema::table('membership_interrupts', function (Blueprint $table): void {
            $table->dropForeign(['member_id']);
            $table->dropForeign(['members_fee_id']);
        });

        Schema::table('members_whitelists', function (Blueprint $table): void {
            $table->dropForeign(['member_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('members_domiciles', function (Blueprint $table): void {
            $table->dropForeign(['address_point_id']);
            $table->dropForeign(['member_id']);
        });

        Schema::table('members', function (Blueprint $table): void {
            $table->dropForeign(['address_point_id']);
            $table->dropForeign(['sequence_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('contacts_countries', function (Blueprint $table): void {
            $table->dropForeign(['contact_id']);
            $table->dropForeign(['country_id']);
        });

        Schema::table('address_points_files', function (Blueprint $table): void {
            $table->dropForeign(['address_point_id']);
            $table->dropForeign(['file_id']);
        });

        Schema::table('address_points_contacts', function (Blueprint $table): void {
            $table->dropForeign(['address_point_id']);
            $table->dropForeign(['contact_id']);
        });

        Schema::table('address_points', function (Blueprint $table): void {
            $table->dropForeign(['country_id']);
            $table->dropForeign(['street_id']);
            $table->dropForeign(['town_id']);
        });

        Schema::table('streets', function (Blueprint $table): void {
            $table->dropForeign(['town_id']);
        });
    }
};
