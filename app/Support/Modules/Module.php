<?php

declare(strict_types=1);

namespace App\Support\Modules;

/**
 * Moduly, které jde zapnout a vypnout.
 *
 * Ze šestadvaceti přepínačů staré verze jich zůstává osmnáct a přibývá
 * `ipv6` (5.18). Odpadají `mobile_app`, `phone_invoices`, `ulogd`,
 * `vtiger`, `cgi` a `self_registration` (kapitola 8), `office` se slévá do
 * `keys` a `users` je **vždy zapnutý** — jeho příznak ve staré verzi ukazuje
 * na `users_enabled` sdílený s `phone_invoices` a v produkci chybí, takže
 * přepínatelný být přestává (rozhodnuto 2026-10-02).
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

    /** Klíč nastavení, který modul zapíná. */
    public function setting(): string
    {
        return match ($this) {
            self::ConnectionRequest => 'connection_request_enable',
            self::ForgottenPassword => 'forgotten_password',
            self::Ipv6 => 'ipv6_enabled',
            default => $this->value.'_enabled',
        };
    }

    /**
     * Moduly, bez kterých tenhle nedává smysl.
     *
     * @return list<self>
     */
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
