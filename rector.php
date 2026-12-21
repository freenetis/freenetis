<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php80\Rector\Ternary\TernaryToNullsafeCoalesceRector;

/**
 * Jen nová aplikace. Stará Kohana se neupravuje — běží dál beze změny.
 */
return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/database',
        __DIR__.'/routes',
        __DIR__.'/tests',
    ])
    ->withPhpSets()
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        privatization: true,
        earlyReturn: true,
    )
    ->withSkip([
        // A null the record holds would give way to the default.
        TernaryToNullsafeCoalesceRector::class,
        // A class name as the old data stored it, not a reference to the class.
        StringClassNameToClassConstantRector::class => [
            __DIR__.'/database/migrations/2026_12_21_100100_a_user_holds_roles_under_the_name_of_its_table.php',
            __DIR__.'/tests/Feature/Activity/MorphMapTest.php',
        ],
    ]);
