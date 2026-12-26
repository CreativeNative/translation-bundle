<?php

declare(strict_types=1);

/*
 * The shared PHP-CS-Fixer rule set (dev-kit, `.dev-kit/standards.md` § Coding standard).
 *
 * A copy from the kit: change it in the kit, never here. A repository's own
 * `.php-cs-fixer.dist.php` holds the finder and the cache file, and takes the rules from here:
 *
 *     ->setRiskyAllowed(true)
 *     ->setRules([
 *         ...require __DIR__ . '/.dev-kit/php-cs-fixer.rules.php',
 *         // additions of this repository, each with its reason
 *     ])
 *
 * The set is the one three applications had each written out by hand and kept identical; it
 * is here so that it cannot drift and a new repository does not start from a guess.
 */

return [
    '@PSR12'                                 => true,
    '@Symfony'                               => true,
    'array_syntax'                           => ['syntax' => 'short'],
    'nullable_type_declaration'              => ['syntax' => 'union'],
    'ordered_imports'                        => ['sort_algorithm' => 'alpha'],
    'ordered_class_elements'                 => true,
    'method_argument_space'                  => true,
    'no_unused_imports'                      => true,
    'strict_param'                           => true,
    'declare_strict_types'                   => true,
    'phpdoc_align'                           => false,
    'phpdoc_order'                           => true,
    'single_quote'                           => true,
    'binary_operator_spaces'                 => ['default' => 'align_single_space_minimal'],
    'trailing_comma_in_multiline'            => ['elements' => ['arrays', 'arguments', 'parameters']],
    'no_superfluous_phpdoc_tags'             => true,
    'simplified_if_return'                   => true,
    'simplified_null_return'                 => true,
    'no_blank_lines_after_class_opening'     => true,
    'multiline_whitespace_before_semicolons' => true,
    'no_trailing_whitespace_in_string'       => true,
];
