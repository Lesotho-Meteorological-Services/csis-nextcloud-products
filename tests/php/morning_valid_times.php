<?php

declare(strict_types=1);

// E-06 Morning forecast: valid time ranges.
// Run with tests/php/run.sh.

require_once __DIR__ . '/bootstrap.php';

use OCA\CSISProducts\Service\DocxTemplateService;
use OCA\CSISProducts\Service\StructuredProductRegistry;

$registry = \OCP\Server::get(StructuredProductRegistry::class);
$docx = \OCP\Server::get(DocxTemplateService::class);
$def = $registry->get('morning');

// 1. Definition exposes only the two allowed choices.
$field = null;
foreach ($def['fields'] as $f) {
	if ($f['name'] === 'forecast_valid_time_mode') {
		$field = $f;
	}
}
$values = array_column($field['options'], 'value');
check('options are exactly [06:00 – 18:00, __custom__]', $values === ['06:00 – 18:00', '__custom__'], json_encode($values, JSON_UNESCAPED_UNICODE));
check('default is 06:00 – 18:00', $field['default'] === '06:00 – 18:00');
check('product label is Morning Weather Forecast', $def['label'] === 'Morning Weather Forecast');

$base = [
	'issue_date' => date('Y-m-d'),
	'weather_description_en' => 'Partly cloudy and warm.',
	'weather_description_st' => 'Ho tla ba le maru a fokolang.',
	'temperature_table' => [['area' => 'Maseru', 'temperature' => '24']],
];
$run = fn (array $extra) => $registry->normalizeAndValidate($def, $base + $extra);

// 2. Standard range accepted.
$r = $run(['forecast_valid_time_mode' => '06:00 – 18:00']);
check('06:00 – 18:00 accepted', $r['errors'] === [], json_encode($r['errors']));
check('06:00 – 18:00 valid time built', ($r['values']['forecast_valid_time'] ?? '') === '06:00 – 18:00');

// 3. Removed ranges rejected server-side (a stale form or crafted request).
foreach (['06:00 – 12:00', '06:00 – 15:00'] as $removed) {
	$r = $run(['forecast_valid_time_mode' => $removed]);
	check("$removed rejected", isset($r['errors']['forecast_valid_time_mode']), $r['errors']['forecast_valid_time_mode'] ?? 'no error');
}

// 4. Custom range accepted and built.
$r = $run(['forecast_valid_time_mode' => '__custom__', 'forecast_valid_time_start' => '09:00', 'forecast_valid_time_end' => '17:00']);
check('custom 09:00–17:00 accepted', $r['errors'] === [], json_encode($r['errors']));
$custom = $r['values']['forecast_valid_time'] ?? '';
check('custom valid time built', str_contains($custom, '09:00') && str_contains($custom, '17:00'), $custom);

// 5. Custom without times rejected.
$r = $run(['forecast_valid_time_mode' => '__custom__']);
check('custom without times rejected', isset($r['errors']['forecast_valid_time_mode']), json_encode($r['errors']));

// 6. Render the document for both modes and check the issue line text.
$tpl = dirname((new ReflectionClass(StructuredProductRegistry::class))->getFileName(), 3) . '/resources/templates/' . $def['template'];
foreach (['06:00 – 18:00' => [], '__custom__' => ['forecast_valid_time_start' => '09:00', 'forecast_valid_time_end' => '17:00']] as $mode => $extra) {
	$r = $run(['forecast_valid_time_mode' => $mode] + $extra);
	$content = $docx->render($tpl, $registry->buildPlaceholders('morning', $r['values']), ['type' => 'morning', 'values' => $r['values']]);
	$tmp = tempnam(sys_get_temp_dir(), 'e06_');
	file_put_contents($tmp, $content);
	$zip = new ZipArchive();
	$opened = $zip->open($tmp) === true;
	$xml = $opened ? (string)$zip->getFromName('word/document.xml') : '';
	$text = preg_replace('/\s+/u', ' ', strip_tags(str_replace('</w:p>', "\n", $xml)));
	$expected = 'Morning Forecast Valid: ' . $r['values']['forecast_valid_time'];
	check("render [$mode] contains '$expected'", str_contains($text, $expected));
	check("render [$mode] has no 'daily'", stripos($text, 'daily') === false);
	@unlink($tmp);
}

finish();
