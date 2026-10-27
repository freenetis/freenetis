<?php

declare(strict_types=1);

namespace App\Support\Version;

use App\Support\Locale\Locales;
use App\Support\Modules\Modules;
use App\Ui\ContractVersion;
use Illuminate\Database\QueryException;

/**
 * Co server umí — obsah `/version` (5.3).
 *
 * Frontend podle toho ověří, že je s backendem dvojice, která spolu
 * funguje; cizí volající zjistí, které verze API tu jsou; záloha si vezme
 * verzi aplikace. Stav provozu sem nepatří — `/version` je veřejné, provoz
 * hlásí `/health`.
 */
final readonly class ServerDescription
{
    public const string PRODUCT = 'freenetis';

    /** Povrch `/app` je u dvojice vždy jen jeden; zlom nese verze kontraktu. */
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
     * Stav modulů, nebo `null`, když ještě nejde přečíst nastavení.
     *
     * Před migracemi nebo na prázdné instalaci tabulka `settings` není.
     * Frontend z `null` pozná „instance se aktualizuje" — chyba 500 by mu
     * neřekla nic a ostatní pole odpovědi platí i tak.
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

    /**
     * Schopnosti, které nejsou modul. `true` jen když je věc naprogramovaná
     * i nastavená: push přijde s notifikacemi ve fázi 6 (klíče VAPID),
     * WebAuthn až po 2.0.0 (kapitola 12).
     *
     * @return array{push: bool, webauthn: bool}
     */
    private function capabilities(): array
    {
        return ['push' => false, 'webauthn' => false];
    }
}
