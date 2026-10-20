<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline, skupina c — síť a monitoring.
 *
 * Cílové schéma podle `docs/schema-baseline/`; typy, nullabilita, primární
 * klíče a indexy jsou tam rozhodnuté se zdrojem. Tabulky ani sloupce se
 * nepřejmenovávají (5.8).
 *
 * Cizí klíče zakládá až poslední migrace baseline — `members.user_id`
 * a `users.member_id` míří na sebe navzájem, takže na pořadí tabulek je
 * nelze navázat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clouds', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 50)->collation('cs-CZ-x-icu');
        });

        Schema::create('clouds_subnets', function (Blueprint $table): void {
            $table->bigInteger('cloud_id');
            $table->bigInteger('subnet_id');
            $table->primary(['cloud_id', 'subnet_id']);
            $table->index('subnet_id');
        });

        Schema::create('clouds_users', function (Blueprint $table): void {
            $table->bigInteger('cloud_id');
            $table->bigInteger('user_id');
            $table->primary(['cloud_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('devices', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('user_id')->nullable();
            $table->bigInteger('address_point_id')->nullable();
            $table->string('name', 255)->nullable()->collation('cs-CZ-x-icu');
            $table->integer('type');
            $table->string('trade_name', 50)->nullable();
            $table->smallInteger('operating_system')->nullable();
            $table->boolean('PPPoE_logging_in')->nullable();
            $table->string('login', 30)->nullable();
            $table->string('password', 30)->nullable();
            $table->timestampTz('access_time')->nullable();
            $table->decimal('price', 14, 2)->nullable();
            $table->decimal('payment_rate', 14, 2)->nullable();
            $table->date('buy_date')->nullable();
            $table->string('comment', 254)->nullable();
            $table->smallInteger('autobackup_type')->nullable();
            $table->smallInteger('autobackup_state')->nullable();
            $table->softDeletesTz();
            $table->index('address_point_id');
            $table->index('user_id');
        });

        Schema::create('device_admins', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('device_id')->nullable();
            $table->bigInteger('user_id')->nullable();
            $table->index('device_id');
            $table->index('user_id');
        });

        Schema::create('device_engineers', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('device_id');
            $table->bigInteger('user_id');
            $table->index('device_id');
            $table->index('user_id');
        });

        Schema::create('device_templates', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('enum_type_id');
            $table->string('name', 80);
            $table->jsonb('values');
            $table->boolean('default')->default(false);
            $table->smallInteger('autobackup_type')->nullable();
            $table->index('enum_type_id');
        });

        Schema::create('device_active_links', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('url_pattern', 255);
            $table->string('name', 50);
            $table->string('title', 50);
            $table->boolean('show_in_user_grid');
            $table->boolean('show_in_grid');
            $table->boolean('as_form');
        });

        Schema::create('device_active_links_map', function (Blueprint $table): void {
            $table->bigInteger('device_active_link_id');
            $table->bigInteger('device_id');
            $table->smallInteger('type');
            $table->primary(['device_active_link_id', 'device_id', 'type']);
            $table->index(['device_active_link_id', 'device_id']);
        });

        Schema::create('ifaces', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->integer('type');
            $table->bigInteger('device_id');
            $table->bigInteger('link_id')->nullable();
            $table->macAddress('mac')->nullable();
            $table->string('name', 254)->nullable();
            $table->integer('number')->nullable();
            $table->integer('wireless_mode')->nullable();
            $table->integer('wireless_antenna')->nullable();
            $table->integer('wireless_antenna_gain')->nullable();
            $table->integer('wireless_antenna_azimuth')->nullable();
            $table->integer('port_mode')->nullable();
            $table->string('comment', 254)->nullable();
            $table->softDeletesTz();
            $table->index('device_id');
            $table->index('link_id');
            $table->index('mac');
            $table->index('type');
        });

        Schema::create('ifaces_relationships', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('parent_iface_id');
            $table->bigInteger('iface_id');
            $table->index('iface_id');
            $table->index('parent_iface_id');
        });

        Schema::create('ifaces_vlans', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('iface_id');
            $table->bigInteger('vlan_id');
            $table->boolean('tagged')->nullable();
            $table->boolean('port_vlan')->nullable();
            $table->index('iface_id');
            $table->index('vlan_id');
        });

        Schema::create('vlans', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 254)->nullable();
            $table->integer('tag_802_1q')->nullable();
            $table->string('comment', 254)->nullable();
            $table->unique('tag_802_1q');
            $table->index('name');
        });

        Schema::create('links', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 100)->nullable();
            $table->integer('medium');
            $table->bigInteger('bitrate')->nullable();
            $table->boolean('duplex')->nullable();
            $table->string('wireless_ssid', 255)->nullable();
            $table->integer('wireless_norm')->nullable();
            $table->integer('wireless_frequency')->nullable();
            $table->integer('wireless_channel')->nullable();
            $table->integer('wireless_channel_width')->nullable();
            $table->integer('wireless_polarization')->nullable();
            $table->string('comment', 254)->nullable();
            $table->geometry('gps', 'linestring', 4326)->nullable();
            $table->index('name');
        });

        Schema::create('subnets', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('speed_group_id')->nullable();
            $table->bigInteger('regular_member_speed_class_id')->nullable();
            $table->bigInteger('applicant_speed_class_id')->nullable();
            $table->bigInteger('OSPF_area_id')->nullable();
            $table->string('name', 254)->nullable();
            $table->cidr('network_address')->nullable();
            $table->boolean('redirect')->nullable();
            $table->boolean('dhcp')->default(false);
            $table->boolean('dhcp_expired')->default(false);
            $table->boolean('dns')->default(false);
            $table->softDeletesTz();
            $table->index('applicant_speed_class_id');
            $table->index('name');
            $table->index('network_address');
            $table->index('regular_member_speed_class_id');
            $table->index('speed_group_id');
        });

        Schema::create('subnets_owners', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('subnet_id');
            $table->bigInteger('member_id');
            $table->boolean('redirect')->default(false);
            $table->index('member_id');
            $table->index('redirect');
            $table->index('subnet_id');
        });

        Schema::create('local_subnets', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->cidr('network_address')->nullable();
            $table->unique('network_address');
            $table->index('network_address');
        });

        Schema::create('allowed_subnets', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('member_id');
            $table->bigInteger('subnet_id');
            $table->boolean('enabled')->default(true);
            $table->timestampTz('last_update')->nullable();
            $table->index('member_id');
            $table->index('subnet_id');
        });

        Schema::create('allowed_subnets_counts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('member_id');
            $table->integer('count');
            $table->index('member_id');
        });

        Schema::create('ip_addresses', function (Blueprint $table): void {
            $table->bigInteger('iface_id')->nullable();
            $table->bigInteger('subnet_id')->nullable();
            $table->bigInteger('speed_group_id')->nullable();
            $table->bigInteger('speed_class_id')->nullable();
            $table->bigInteger('member_id')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->boolean('dhcp')->default(false);
            $table->boolean('gateway')->default(false);
            $table->boolean('service')->default(false);
            $table->boolean('dns')->default(false);
            $table->bigIncrements('id');
            $table->unique('ip_address');
            $table->index('dhcp');
            $table->index('dns');
            $table->index('gateway');
            $table->index('iface_id');
            $table->index('ip_address');
            $table->index('member_id');
            $table->index('service');
            $table->index('speed_class_id');
            $table->index('speed_group_id');
            $table->index('subnet_id');
        });

        Schema::create('speed_classes', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 50);
            $table->bigInteger('d_ceil');
            $table->bigInteger('d_rate');
            $table->bigInteger('u_ceil');
            $table->bigInteger('u_rate');
        });

        Schema::create('speed_groups', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('speed_group_id')->nullable();
            $table->string('name', 255);
            $table->bigInteger('d_ceil');
            $table->bigInteger('u_ceil');
            $table->index('speed_group_id');
        });

        Schema::create('monitor_hosts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('device_id');
            $table->smallInteger('state');
            $table->boolean('state_changed');
            $table->timestampTz('state_changed_date')->nullable();
            $table->timestampTz('last_attempt_date')->nullable();
            $table->timestampTz('last_notification_date')->nullable();
            $table->index('device_id');
            $table->index('state');
            $table->index('state_changed');
        });

        Schema::create('dhcp_leases', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('device_id');
            $table->ipAddress('ip_address');
            $table->macAddress('mac_address');
            $table->string('hostname', 255)->default('');
            $table->timestampTz('start');
            $table->timestampTz('end');
            $table->integer('count')->default(1);
            $table->index('count');
            $table->index('device_id');
            $table->index('end');
            $table->index('ip_address');
            $table->index('mac_address');
            $table->index('start');
        });

        Schema::create('dns_zones', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('zone', 255);
            $table->string('fqdn', 255);
            $table->string('ttl', 30);
            $table->string('nameserver', 255)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('sn', 12);
            $table->string('refresh', 30);
            $table->string('retry', 30);
            $table->string('expire', 30);
            $table->string('nx', 30);
            $table->bigInteger('ip_address_id');
            $table->timestampTz('access_time')->nullable();
            $table->index('ip_address_id');
            $table->index('nameserver');
        });

        Schema::create('dns_records', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('dns_zone_id');
            $table->string('name', 255);
            $table->string('ttl', 30);
            $table->string('type', 10);
            $table->text('value');
            $table->string('param', 30);
            $table->index('dns_zone_id');
        });

        Schema::create('dns_zones_map', function (Blueprint $table): void {
            $table->bigInteger('dns_zone_id');
            $table->bigInteger('ip_address_id');
            $table->primary(['dns_zone_id', 'ip_address_id']);
            $table->index('dns_zone_id');
            $table->index('ip_address_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dns_zones_map');
        Schema::dropIfExists('dns_records');
        Schema::dropIfExists('dns_zones');
        Schema::dropIfExists('dhcp_leases');
        Schema::dropIfExists('monitor_hosts');
        Schema::dropIfExists('speed_groups');
        Schema::dropIfExists('speed_classes');
        Schema::dropIfExists('ip_addresses');
        Schema::dropIfExists('allowed_subnets_counts');
        Schema::dropIfExists('allowed_subnets');
        Schema::dropIfExists('local_subnets');
        Schema::dropIfExists('subnets_owners');
        Schema::dropIfExists('subnets');
        Schema::dropIfExists('links');
        Schema::dropIfExists('vlans');
        Schema::dropIfExists('ifaces_vlans');
        Schema::dropIfExists('ifaces_relationships');
        Schema::dropIfExists('ifaces');
        Schema::dropIfExists('device_active_links_map');
        Schema::dropIfExists('device_active_links');
        Schema::dropIfExists('device_templates');
        Schema::dropIfExists('device_engineers');
        Schema::dropIfExists('device_admins');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('clouds_users');
        Schema::dropIfExists('clouds_subnets');
        Schema::dropIfExists('clouds');
    }
};
