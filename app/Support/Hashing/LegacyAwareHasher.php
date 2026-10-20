<?php

declare(strict_types=1);

namespace App\Support\Hashing;

use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Hashing\BcryptHasher;

/**
 * Ověří heslo zahašované starou verzí a řekne, že patří přehašovat.
 *
 * Stará verze ukládá `sha1($password)` bez soli (`models/user.php:463`) —
 * v produkci je takových hesel všech 5151. Nová hesla jsou bcrypt; stará se
 * tiše přepíšou při prvním úspěšném přihlášení, o což se postará Laravel sám
 * (`EloquentUserProvider::rehashPasswordIfRequired()`) právě podle
 * `needsRehash()`.
 *
 * Volitelný `md5` fallback staré verze se nepřenáší (rozhodnuto 2026-10-20):
 * přepínač `pasword_check_for_md5` v produkční `config` vůbec není a žádné
 * heslo nemá 32 znaků, takže ho nic nepoužívá. Kdo by ho přesto měl, projde
 * přes zapomenuté heslo.
 */
final readonly class LegacyAwareHasher implements Hasher
{
    private const int LEGACY_LENGTH = 40;

    public function __construct(private BcryptHasher $bcrypt) {}

    /** @param  array<string, mixed>  $options */
    public function make(#[\SensitiveParameter] $value, array $options = []): string
    {
        return $this->bcrypt->make($value, $options);
    }

    /** @param  array<string, mixed>  $options */
    public function check(#[\SensitiveParameter] $value, $hashedValue, array $options = []): bool
    {
        if ($hashedValue === '') {
            return false;
        }

        if ($this->isLegacy($hashedValue)) {
            return hash_equals($hashedValue, sha1((string) $value));
        }

        // Cokoliv jiného než bcrypt by `BcryptHasher` ohlásil výjimkou —
        // třeba `md5`, který stará verze uměla jako fallback. Neznámý tvar
        // hesla je odmítnuté přihlášení, ne chyba serveru.
        if (password_get_info($hashedValue)['algoName'] !== 'bcrypt') {
            return false;
        }

        return $this->bcrypt->check($value, $hashedValue, $options);
    }

    /** @param  array<string, mixed>  $options */
    public function needsRehash($hashedValue, array $options = []): bool
    {
        if (password_get_info($hashedValue)['algoName'] !== 'bcrypt') {
            return true;
        }

        return $this->bcrypt->needsRehash($hashedValue, $options);
    }

    /** @return array{algo: int|string|null, algoName: string, options: array<string, mixed>} */
    public function info($hashedValue): array
    {
        if ($this->isLegacy($hashedValue)) {
            return ['algo' => null, 'algoName' => 'sha1', 'options' => []];
        }

        return password_get_info($hashedValue);
    }

    private function isLegacy(string $hashedValue): bool
    {
        return strlen($hashedValue) === self::LEGACY_LENGTH
            && ctype_xdigit($hashedValue);
    }
}
