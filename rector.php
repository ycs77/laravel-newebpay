<?php

use Rector\Config\RectorConfig;
use Rector\TypeDeclaration\Rector\StmtsAwareInterface\SafeDeclareStrictTypesRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
        __DIR__.'/tests/Feature',
        __DIR__.'/tests/Unit',
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        privatization: true,
        carbon: true,
    )
    ->withPhpSets()
    ->withSkip([
        SafeDeclareStrictTypesRector::class,
    ]);
