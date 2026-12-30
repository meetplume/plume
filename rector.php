<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php83\Rector\ClassMethod\AddOverrideAttributeToOverriddenMethodsRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withSkip([
        // Gone from the recent versions of Rector, which refuse to skip a rule they do not have.
        ...(class_exists(AddOverrideAttributeToOverriddenMethodsRector::class) ? [AddOverrideAttributeToOverriddenMethodsRector::class] : []),
        // Names the host's Inertia middleware, a package Plume does not depend on.
        StringClassNameToClassConstantRector::class => [__DIR__.'/src/PlumeConfiguration.php'],
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        privatization: true,
        earlyReturn: true,
        codingStyle: true,
    )
    ->withPhpSets();
