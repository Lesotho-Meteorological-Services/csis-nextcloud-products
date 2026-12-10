<?php

declare(strict_types=1);

// E-08 Station grid: station list, ordering, validation and document rows.
// Run with tests/php/run.sh.

require_once __DIR__ . '/bootstrap.php';

use OCA\CSISProducts\Service\DocxTemplateService;
use OCA\CSISProducts\Service\StructuredProductRegistry;

$registry = \OCP\Server::get(StructuredProductRegistry::class);
$docx = \OCP\Server::get(DocxTemplateService::class);
$tplDir = dirname((new ReflectionClass(StructuredProductRegistry::class))->getFileName(), 3) . '/resources/templates/';

function tableRows(string $content): array {
	$tmp = tempnam(sys_get_temp_dir(), 'e08_');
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
		$cells = [];
		foreach ($xp->query('./w:tc', $tr) as $tc) {
			$cells[] = trim($tc->textContent);
		}
		$out[] = $cells;
	}
	return $out;
}

// ---------- Morning ----------
$def = $registry->get('morning');
$tableField = array_values(array_filter($def['fields'], fn ($f) => $f['name'] === 'temperature_table'))[0];
$stations = array_column($tableField['areaOptions'], 'value');
check('morning: station list has 13 stations', count($stations) === 13, implode(', ', $stations));

$base = [
	'forecast_valid_time_mode' => '06:00 – 18:00',
	'weather_description_en' => 'Sunny.',
	'weather_description_st' => 'Ho tla chaba.',
];
$m = fn (array $rows) => $registry->normalizeAndValidate($def, $base + ['temperature_table' => $rows]);

// Submitted out of order, with a blank station: output is in station order, blank skipped.
$r = $m([
	['area' => 'Semonkong', 'temperature' => '12'],
	['area' => 'Maseru', 'temperature' => '24'],
	['area' => 'Mafeteng', 'temperature' => ''],
	['area' => 'Quthing', 'temperature' => '-3'],
]);
check('morning: valid submission accepted', $r['errors'] === [], json_encode($r['errors']));
check('morning: rows sorted into station order, blank skipped',
	array_column($r['values']['temperature_table'], 'area') === ['Maseru', 'Quthing', 'Semonkong'],
	implode(',', array_column($r['values']['temperature_table'], 'area')));

$r = $m([]);
check('morning: no stations filled -> error', ($r['errors']['temperature_table'] ?? '') === 'Enter temperatures for at least one station.', $r['errors']['temperature_table'] ?? '');
$r = $m([['area' => 'Maseru', 'temperature' => '60']]);
check('morning: out of range names the station', ($r['errors']['temperature_table'] ?? '') === 'Maseru: temperature must be between -10 and 50°C.', $r['errors']['temperature_table'] ?? '');
$r = $m([['area' => 'Atlantis', 'temperature' => '20']]);
check('morning: unknown station rejected', str_contains($r['errors']['temperature_table'] ?? '', 'not in the station list'), $r['errors']['temperature_table'] ?? '');
$r = $m([['area' => 'Maseru', 'temperature' => '20'], ['area' => 'Maseru', 'temperature' => '21']]);
check('morning: duplicate station rejected', str_contains($r['errors']['temperature_table'] ?? '', 'more than once'), $r['errors']['temperature_table'] ?? '');

// All 13 stations in one go -> 13 rows in the document, in order.
$all = array_map(fn ($s, $i) => ['area' => $s, 'temperature' => (string)(10 + $i)], $stations, array_keys($stations));
$r = $m(array_reverse($all));
check('morning: all 13 stations accepted', $r['errors'] === [], json_encode($r['errors']));
$content = $docx->render($tplDir . $def['template'], $registry->buildPlaceholders('morning', $r['values']), ['type' => 'morning', 'values' => $r['values']]);
$rows = tableRows($content);
$body = array_slice($rows, 1);
check('morning doc: 13 data rows', count($body) === 13, (string)count($body));
check('morning doc: rows in station order', array_column($body, 0) === $stations);
check('morning doc: temperatures match', array_column($body, 1) === array_map(fn ($i) => (string)(10 + $i), array_keys($stations)));

// Partial set -> only filled stations in the document, no empty rows.
$r = $m([['area' => 'Leribe', 'temperature' => '19'], ['area' => 'Maseru', 'temperature' => '24']]);
$rows = array_slice(tableRows($docx->render($tplDir . $def['template'], $registry->buildPlaceholders('morning', $r['values']), ['type' => 'morning', 'values' => $r['values']])), 1);
check('morning doc: partial set -> 2 rows, no blanks', $rows === [['Maseru', '24'], ['Leribe', '19']], json_encode($rows, JSON_UNESCAPED_UNICODE));

// ---------- Two-day ----------
$def2 = $registry->get('two_day');
$tf2 = array_values(array_filter($def2['fields'], fn ($f) => $f['name'] === 'temperature_table'))[0];
check('two-day: blank default row removed', !array_key_exists('default', $tf2));
check('two-day: same 13-station list', array_column($tf2['areaOptions'], 'value') === $stations);

$twoBase = [];
foreach ($def2['fields'] as $f) {
	if ($f['name'] === 'temperature_table') {
		continue;
	}
	$twoBase[$f['name']] = match ($f['type']) {
		'date' => date('Y-m-d'),
		'time' => '18:00',
		default => 'Test text',
	};
}
$row = fn ($a, $v) => ['area' => $a, 'max_this_afternoon' => $v[0], 'min_tonight' => $v[1], 'max_tomorrow' => $v[2], 'min_tomorrow' => $v[3]];
$t = fn (array $rows) => $registry->normalizeAndValidate($def2, $twoBase + ['temperature_table' => $rows]);

$r = $t([$row('Mokhotlong', ['14', '-4', '15', '-3']), $row('Maseru', ['25', '9', '26', '10']), $row('Berea', ['', '', '', ''])]);
check('two-day: valid submission accepted', !isset($r['errors']['temperature_table']), json_encode($r['errors']));
check('two-day: sorted, fully blank row skipped', array_column($r['values']['temperature_table'] ?? [], 'area') === ['Maseru', 'Mokhotlong']);
$r = $t([$row('Maseru', ['25', '', '26', '10'])]);
check('two-day: partial row names the station', ($r['errors']['temperature_table'] ?? '') === 'Maseru: enter all four temperatures or leave the row blank.', $r['errors']['temperature_table'] ?? '');
$r = $t([$row('Maseru', ['25', 'abc', '26', '10'])]);
check('two-day: non-numeric names the station', str_contains($r['errors']['temperature_table'] ?? '', 'Maseru: temperatures must be numbers'), $r['errors']['temperature_table'] ?? '');
$r = $t([]);
check('two-day: nothing filled -> error', ($r['errors']['temperature_table'] ?? '') === 'Enter temperatures for at least one station.');

$r = $t([$row('Mokhotlong', ['14', '-4', '15', '-3']), $row('Maseru', ['25', '9', '26', '10'])]);
if (!isset($r['errors']['temperature_table'])) {
	$rows = array_slice(tableRows($docx->render($tplDir . $def2['template'], $registry->buildPlaceholders('two_day', $r['values']), ['type' => 'two_day', 'values' => $r['values']])), 1);
	check('two-day doc: 2 rows in order with values', $rows === [['Maseru', '25', '09', '26', '10'], ['Mokhotlong', '14', "\u{2212}04", '15', "\u{2212}03"]], json_encode($rows));
}
if ($r['errors'] !== []) {
	echo '  (other two-day field errors from synthetic test data: ' . json_encode(array_keys($r['errors'])) . ")\n";
}

finish();
