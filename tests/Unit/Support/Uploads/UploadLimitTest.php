<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Uploads;

use App\Support\Uploads\UploadLimit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UploadLimitTest extends TestCase
{
    #[DataProvider('sizes')]
    public function test_it_reads_an_ini_size_in_bytes(string $ini, int $bytes): void
    {
        $this->assertSame($bytes, UploadLimit::iniBytes($ini));
    }

    /** @return array<string, array{string, int}> */
    public static function sizes(): array
    {
        return [
            'megabytes' => ['16M', 16 * 1024 * 1024],
            'lower case' => ['2g', 2 * 1024 * 1024 * 1024],
            'kilobytes' => [' 512K ', 512 * 1024],
            'bytes' => ['4096', 4096],
            'no limit' => ['0', 0],
            'unset' => ['', 0],
        ];
    }

    public function test_the_smaller_of_the_two_caps_decides(): void
    {
        $this->assertSame(2 * 1024 * 1024, UploadLimit::smallest('2M', '8M'));
        $this->assertSame(8 * 1024 * 1024, UploadLimit::smallest('16M', '8M'));
    }

    public function test_a_cap_of_zero_limits_nothing(): void
    {
        $this->assertSame(2 * 1024 * 1024, UploadLimit::smallest('2M', '0'));
        $this->assertSame(0, UploadLimit::smallest('0', '0'));
    }
}
