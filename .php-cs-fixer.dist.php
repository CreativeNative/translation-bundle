<?php

$finder = new PhpCsFixer\Finder()
    ->in([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->exclude( __DIR__ . '/docker')
    ->exclude( __DIR__ . '/var')
    ->exclude( __DIR__ . '/vendor')
    ->name('*.php')
    ->ignoreDotFiles(true)
    ->ignoreVCS(true);

return new PhpCsFixer\Config()
    ->setRiskyAllowed(true)
    ->setRules([
        // The shared rule set (.dev-kit/standards.md § 4).
        ...require __DIR__ . '/.dev-kit/php-cs-fixer.rules.php',
        // Additions of this bundle:
        // an inline `@var` keeps its docblock form, because PHPStan reads it only there
        'phpdoc_to_comment' => ['ignored_tags' => ['var']],
        // setUp()/tearDown() stay protected, as PHPUnit declares them
        'php_unit_set_up_tear_down_visibility' => true,
        // `\count()` and the other compiler-optimised functions resolve without a namespace
        // lookup; the bundle runs on every entity load of its consumers
        'native_function_invocation' => ['include' => ['@compiler_optimized'], 'scope' => 'namespaced', 'strict' => true],
    ])
    ->setParallelConfig(PhpCsFixer\Runner\Parallel\ParallelConfigFactory::detect())
    ->setFinder($finder)
    ->setUsingCache(true)
    ->setCacheFile('/var/cache/.php-cs-fixer.cache');
