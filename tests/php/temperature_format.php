<?php

declare(strict_types=1);

// E-10 Temperature presentation: two digits with the sign first.
// Run with tests/php/run.sh.

require_once __DIR__ . '/bootstrap.php';

use OCA\CSISProducts\Service\DocxTemplateService;
use OCA\CSISProducts\Service\StructuredProductRegistry;
use OCA\CSISProducts\Service\TemperatureFormatter as T;

$registry = \OCP\Server::get(StructuredProductRegistry::class);
$docx = \OCP\Server::get(DocxTemplateService::class);
$tplDir = dirname((new ReflectionClass(StructuredProductRegistry::class))->getFileName(), 3) . '/resources/templates/';
$m = "\u{2212}";

// 1. Formatter rules
$cases = [
	['5', '05'], ['-2', "{$m}02"], ['0', '00'], ['-0', '00'], ['24', '24'], ['-10', "{$m}10"], ['50', '50'],
	['05', '05'], ['007', '07'], [5, '05'], [-3, "{$m}03"], [24.5, '24.5'], ['5.5', '05.5'], ['-2.5', "{$m}02.5"],
	['24.0', '24'], ['-0.0', '00'], ['+7', '07'], ["{$m}4", "{$m}04"], ["\u{2013}6", "{$m}06"], [' 8 ', '08'],
	['n/a', 'n/a'], ['', ''],
];
foreach ($cases as [$in, $want]) {
	$got = T::format($in);
	check(sprintf('format(%s) = %s', var_export($in, true), $want), $got === $want, $got);
}

// 2. Stored values stay unpadded numbers (Morning)
$def = $registry->get('morning');
$r = $registry->normalizeAndValidate($def, [
	'forecast_valid_time_mode' => '06:00 – 18:00', 'weather_description_en' => 'x', 'weather_description_st' => 'x',
	'temperature_table' => [['area' => 'Maseru', 'temperature' => '5'], ['area' => 'Mokhotlong', 'temperature' => '-2'], ['area' => 'Semonkong', 'temperature' => '0']],
]);
check('morning: valid', $r['errors'] === [], json_encode($r['errors']));
check('morning: stored values unpadded ints', array_column($r['values']['temperature_table'], 'temperature') === [5, -2, 0], json_encode(array_column($r['values']['temperature_table'], 'temperature')));

function tableRows(string $content): array {
	$tmp = tempnam(sys_get_temp_dir(), 'e10_');
	file_put_contents($tmp, $content);
	$zip = new ZipArchive();
	$zip->open($tmp);
	$dom = new DOMDocument();
	$dom->loadXML((string)$zip->getFromName('word/document.xml'));
	$zip->close();
	@unlink($tmp);
	$xp = new DOMXPath($dom);
	$xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
	$out = [];
	foreach ($xp->query('(//w:body/w:tbl)[1]/w:tr') as $tr) {
		$c = [];
		foreach ($xp->query('./w:tc', $tr) as $tc) {
			$c[] = trim($tc->textContent);
		} $out[] = $c;
	}
	return array_slice($out, 1);
}
$morningDoc = $docx->render($tplDir . $def['template'], $registry->buildPlaceholders('morning', $r['values']), ['type' => 'morning', 'values' => $r['values']]);
$rows = tableRows($morningDoc);
check('morning doc: 05 / −02 / 00', $rows === [['Maseru', '05'], ['Mokhotlong', "{$m}02"], ['Semonkong', '00']], json_encode($rows, JSON_UNESCAPED_UNICODE));

// 3. Mid-day update: stored values as entered, document padded
$def2 = $registry->get('two_day');
$vals = ['issue_date' => '2026-12-10', 'forecast_valid_until_date' => '2026-12-11', 'forecast_valid_until_time' => '12:00',
	'today_date' => '2026-12-10', 'today_description_english' => 'x', 'tomorrow_date' => '2026-12-11', 'tomorrow_description_english' => 'x',
	'kajeno_date' => '2026-12-10', 'kajeno_description_sesotho' => 'x', 'hosane_date' => '2026-12-11', 'hosane_description_sesotho' => 'x',
	'temperature_table' => [
		['area' => 'Maseru', 'max_this_afternoon' => '27', 'min_tonight' => '9', 'max_tomorrow' => '28', 'min_tomorrow' => '0'],
		['area' => 'Mokhotlong', 'max_this_afternoon' => '8', 'min_tonight' => '-4', 'max_tomorrow' => '7.5', 'min_tomorrow' => '-10'],
	]];
$r2 = $registry->normalizeAndValidate($def2, $vals);
check('mid-day: valid', $r2['errors'] === [], json_encode($r2['errors']));
check('mid-day: stored values unchanged', $r2['values']['temperature_table'][1]['min_tonight'] === '-4' && $r2['values']['temperature_table'][0]['min_tonight'] === '9');
$middayDoc = $docx->render($tplDir . $def2['template'], $registry->buildPlaceholders('two_day', $r2['values']), ['type' => 'two_day', 'values' => $r2['values']]);
$rows = tableRows($middayDoc);
check('mid-day doc: padded with sign first', $rows === [['Maseru', '27', '09', '28', '00'], ['Mokhotlong', '08', "{$m}04", '07.5', "{$m}10"]], json_encode($rows, JSON_UNESCAPED_UNICODE));

finish();
