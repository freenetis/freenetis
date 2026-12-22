<?php

declare(strict_types=1);

namespace App\Support\Version;

/**
 * The contract version `/version` reports, by which a frontend tells it works with this backend: within 0.x the
 * same minor, from 1.0 the same major and the same or a higher minor. It is `contractVersion` of the frontend's `contract/index.ts`,
 * which files the schemas of both layers under it; the copies of the old envelope's schemas carry it in `$id`.
 */
final class AppContract
{
    public const string VERSION = '0.23.0';
}
