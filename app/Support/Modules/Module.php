<?php

declare(strict_types=1);

namespace App\Support\Modules;

/**
 * Against the legacy switches: `mobile_app`, `phone_invoices`, `ulogd`, `vtiger`, `cgi` and `self_registration`
 * are dropped, `office` merges into `keys`, `ipv6` is new, and `users` is always on (its legacy flag is
 * shared with `phone_invoices` and missing in production).
 */
enum Module: string
{
    case AllowedSubnets = 'allowed_subnets';
    case Api = 'api';
    case Approval = 'approval';
    case ConnectionRequest = 'connection_request';
    case Email = 'email';
    case Finance = 'finance';
    case ForgottenPassword = 'forgotten_password';
    case Ipv6 = 'ipv6';
    case Keys = 'keys';
    case MembershipInterrupt = 'membership_interrupt';
    case Monitoring = 'monitoring';
    case Networks = 'networks';
    case Notification = 'notification';
    case Qos = 'qos';
    case Redirection = 'redirection';
    case Sms = 'sms';
    case Snmp = 'snmp';
    case TicketSystem = 'ticket_system';
    case Works = 'works';

    /**
     * A feature of the installation, switched in its settings: the gateways of e-mail and SMS, the API and the
     * forgotten password. Every other module is offered by the type of a tenant and switched by the tenant.
     */
    public function ofInstallation(): bool
    {
        return in_array($this, [self::Api, self::Email, self::ForgottenPassword, self::Sms], true);
    }

    /** @return list<self> what the type of a tenant may offer */
    public static function ofTenants(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $module): bool => ! $module->ofInstallation()));
    }

    /** The settings key that switches the module on. */
    public function setting(): string
    {
        return match ($this) {
            self::ConnectionRequest => 'connection_request_enable',
            self::ForgottenPassword => 'forgotten_password',
            self::Ipv6 => 'ipv6_enabled',
            default => $this->value.'_enabled',
        };
    }

    /** @return list<self> */
    public function dependencies(): array
    {
        return match ($this) {
            self::AllowedSubnets => [self::Notification, self::Redirection],
            self::ConnectionRequest => [self::Networks],
            self::ForgottenPassword => [self::Email],
            self::Ipv6 => [self::Networks],
            self::Monitoring => [self::Networks, self::Email, self::Notification],
            self::Qos => [self::Networks],
            self::Redirection => [self::Networks, self::Notification],
            self::Snmp => [self::Networks],
            self::Works => [self::Approval],
            default => [],
        };
    }
}
