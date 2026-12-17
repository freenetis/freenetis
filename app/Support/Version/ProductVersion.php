<?php

declare(strict_types=1);

namespace App\Support\Version;

/** The only place the number is written; `-dev` until the release, so a development build cannot pass for the released 2.0.0. */
final readonly class ProductVersion
{
    public const string NUMBER = '2.0.0-dev';

    /** @param  string|null  $build  the short hash of the commit the image was built from */
    public function __construct(private ?string $build) {}

    public function number(): string
    {
        return self::NUMBER;
    }

    public function build(): ?string
    {
        return $this->build;
    }

    /** The SemVer form with the build: `2.0.0-dev+be577199`. */
    public function full(): string
    {
        return $this->build === null ? self::NUMBER : self::NUMBER.'+'.$this->build;
    }
}
