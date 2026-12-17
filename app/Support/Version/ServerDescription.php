<?php

declare(strict_types=1);

namespace App\Support\Version;

use App\Support\Locale\Locales;
use App\Support\Modules\Modules;
use App\Ui\ContractVersion;
use Illuminate\Database\QueryException;

/** The body of the public `/version`; the state of operation does not belong here, `/health` reports it. */
final readonly class ServerDescription
{
    public const string PRODUCT = 'freenetis';

    /** `/app` has a single version per backend and frontend pair; a break is carried by the contract version. */
    public const string APP_API = 'v1';

    public const string PUBLIC_API = 'v1';

    public const string MACHINE_API = 'v1';

    public function __construct(
        private ProductVersion $version,
        private Modules $modules,
        private Locales $locales,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'product' => self::PRODUCT,
            'version' => $this->version->number(),
            'build' => $this->version->build(),
            'app_api' => ['current' => self::APP_API, 'contract' => ContractVersion::VERSION],
            'public_api' => $this->surface(self::PUBLIC_API),
            'machine_api' => $this->surface(self::MACHINE_API),
            'modules' => $this->modules(),
            'capabilities' => $this->capabilities(),
            'locales' => $this->locales->all(),
        ];
    }

    /**
     * `null` when the `settings` table is not there yet (before migrations): the frontend reads it as "updating".
     *
     * @return array<string, bool>|null
     */
    private function modules(): ?array
    {
        try {
            return $this->modules->all();
        } catch (QueryException) {
            return null;
        }
    }

    /** @return array{current: string, supported: list<string>, deprecated: list<string>} */
    private function surface(string $current): array
    {
        return ['current' => $current, 'supported' => [$current], 'deprecated' => []];
    }

    /** @return array{push: bool, webauthn: bool} `true` only once the capability is both implemented and configured */
    private function capabilities(): array
    {
        return ['push' => false, 'webauthn' => false];
    }
}
