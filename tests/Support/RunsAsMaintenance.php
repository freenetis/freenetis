<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * A test of work the owner of the schema does, the conversion or the backup,
 * which the row rules of the tenants do not hold; every other test reads and
 * writes as the application does.
 */
trait RunsAsMaintenance {}
