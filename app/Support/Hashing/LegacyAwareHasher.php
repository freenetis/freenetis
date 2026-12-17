<?php

declare(strict_types=1);

namespace App\Support\Hashing;

use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Hashing\BcryptHasher;

/**
 * The legacy app stores an unsalted `sha1($password)`; such a hash verifies here and reports `needsRehash()`,
 * so the first successful login replaces it with bcrypt. The legacy optional `md5` fallback is deliberately
 * not ported: production holds no such hash, and whoever had one goes through the forgotten password.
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

        // `BcryptHasher` throws on anything but bcrypt; an unknown hash is a refused login, not a server error.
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
