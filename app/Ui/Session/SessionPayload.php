<?php

declare(strict_types=1);

namespace App\Ui\Session;

use App\Ui\Envelope\UiPayload;

/**
 * Přihlášený uživatel tak, jak z něj frontend staví kostru aplikace
 * (kontrakt `session`). Klíče drží jména ze staré `frontend/user_info`,
 * protože je frontend čte v menu, hlavičce i u oblíbených.
 *
 * `menu_badges` je prázdný objekt, dokud nepřijdou domény, ze kterých se
 * počítají (tikety, finance, práce, členové).
 */
final readonly class SessionPayload implements UiPayload
{
    /**
     * @param  list<array{id: int, title: string, page: string, tenant: string|null, default_page: bool}>  $favourites
     * @param  list<array{slug: string, name: string, color: string, short: string}>  $tenants  the tenants the reader may choose from
     * @param  string|null  $tenant  the one the address chose, null for "Vše"
     * @param  string|null  $homeTenant  the tenant of the reader's member, when they may choose it
     */
    public function __construct(
        private int $userId,
        private string $username,
        private string $fullName,
        private ?int $userType,
        private ?int $memberId,
        private ?int $memberAccountId,
        private string $currency,
        private string $mapyczToken,
        private array $favourites,
        private ?string $ipAddress,
        private string $landing,
        private int $maxUploadSize,
        private array $tenants = [],
        private ?string $tenant = null,
        private ?string $homeTenant = null,
    ) {}

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return [
            'currency' => $this->currency,
            'favourites' => $this->favourites,
            'ip_address' => $this->ipAddress,
            'mapycz_token' => $this->mapyczToken,
            'member_account_id' => $this->memberAccountId,
            'max_upload_size' => $this->maxUploadSize,
            'member_id' => $this->memberId,
            'menu_badges' => new \stdClass,
            'user_full_name' => $this->fullName,
            'user_id' => $this->userId,
            'user_type' => $this->userType,
            'username' => $this->username,
            'landing' => $this->landing,
            'tenants' => $this->tenants,
            'tenant' => $this->tenant,
            'home_tenant' => $this->homeTenant,
        ];
    }
}
