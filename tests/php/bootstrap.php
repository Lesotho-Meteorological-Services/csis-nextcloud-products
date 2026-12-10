<?php

declare(strict_types=1);

/**
 * Shared helpers for the product tests. These are command-line scripts run inside the
 * Nextcloud container (see tests/php/run.sh); they load Nextcloud and call the app's
 * services directly. They write nothing to user storage.
 */

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}

require_once (getenv('NEXTCLOUD_ROOT') ?: '/var/www/html') . '/lib/base.php';

$GLOBALS['csisTestPass'] = 0;
$GLOBALS['csisTestFail'] = 0;

function check(string $name, bool $ok, string $detail = ''): void {
	$ok ? $GLOBALS['csisTestPass']++ : $GLOBALS['csisTestFail']++;
	echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? "  [$detail]" : '') . "\n";
}

function finish(): never {
	printf("\n%d passed, %d failed\n", $GLOBALS['csisTestPass'], $GLOBALS['csisTestFail']);
	exit($GLOBALS['csisTestFail'] === 0 ? 0 : 1);
}
