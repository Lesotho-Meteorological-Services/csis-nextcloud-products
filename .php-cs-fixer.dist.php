<?php

declare(strict_types=1);

// PHP CS Fixer with Nextcloud's coding standard. Run with `composer cs:check` or `composer cs:fix`.

require_once __DIR__ . '/vendor/autoload.php';

use Nextcloud\CodingStandard\Config;

$config = new Config();
$config
	->getFinder()
	->ignoreVCSIgnored(true)
	->notPath('node_modules')
	->notPath('vendor')
	->in(array_filter([__DIR__ . '/lib', __DIR__ . '/tests'], 'is_dir'));

return $config;
