<?php

$finder = (new PhpCsFixer\Finder())
    ->in([
        __DIR__ . '/lib',
        __DIR__ . '/tests',
    ])
;

/** @var PhpCsFixer\Config $config */
$config = require __DIR__ . '/../../../.php-cs-fixer.common.php';

return $config
    ->setCacheFile(sys_get_temp_dir() . '/php-cs-fixer.plugin-galette-auto.cache')
    ->setFinder($finder)
;
