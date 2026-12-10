<?php

declare(strict_types=1);

// Weekly forecast: seven days, Friday to Thursday.
// Run with tests/php/run.sh.

require_once __DIR__ . '/bootstrap.php';

use OCA\CSISProducts\Service\DocxTemplateService;
use OCA\CSISProducts\Service\StructuredProductRegistry;

$registry = \OCP\Server::get(StructuredProductRegistry::class);
$docx = \OCP\Server::get(DocxTemplateService::class);
$appDir = dirname((new ReflectionClass(StructuredProductRegistry::class))->getFileName(), 3);

$def = $registry->get('weekly');
$fields = array_column($def['fields'], null, 'name');
$start = $fields['weekly_period_start'];
$end = $fields['weekly_period_end'];
$daily = $fields['daily_entries'];

// Defaults: the upcoming Friday (today if it is Friday) through Thursday
$today = new DateTimeImmutable('today');
$expectedStart = $today->modify('friday');
check('default start is a Friday', (new DateTimeImmutable($start['default']))->format('N') === '5', $start['default']);
check('default start is the upcoming Friday', $start['default'] === $expectedStart->format('Y-m-d'), $start['default']);
check('default start is not in the past', $start['default'] >= $today->format('Y-m-d'));
check('default end is the following Thursday', $end['default'] === $expectedStart->modify('+6 days')->format('Y-m-d'), $end['default']);
check('end date is read-only', ($end['readOnly'] ?? false) === true);
check('start date requires a Friday', ($start['weekday'] ?? null) === 5);

// Seven locked daily entries, Fri..Thu
check('exactly seven entries required', ($daily['exactEntries'] ?? null) === 7);
check('rows and dates locked', ($daily['lockRows'] ?? false) === true && ($daily['lockDates'] ?? false) === true);
check('seven default entries', count($daily['default']) === 7, (string)count($daily['default']));
$weekdays = array_map(fn ($e) => (new DateTimeImmutable($e['date']))->format('D'), $daily['default']);
check('default entries run Fri..Thu', $weekdays === ['Fri', 'Sat', 'Sun', 'Mon', 'Tue', 'Wed', 'Thu'], implode(',', $weekdays));
check('default entries start on the period start', $daily['default'][0]['date'] === $start['default']);

// Submission helpers
$buildEntries = function (string $startDate, int $days = 7): array {
	$entries = [];
	for ($i = 0; $i < $days; $i++) {
		$entries[] = [
			'date' => (new DateTimeImmutable($startDate))->modify("+$i days")->format('Y-m-d'),
			'daily_description' => 'Forecast day ' . ($i + 1) . '.',
			'wind_description' => 'Wind day ' . ($i + 1) . '.',
		];
	}
	return $entries;
};
$submit = fn (array $v) => $registry->normalizeAndValidate($def, $v);
$valid = [
	'weekly_period_start' => '2026-12-11',
	'weekly_period_end' => '2026-12-17',
	'weekly_summary' => 'A warm week with isolated thundershowers.',
	'daily_entries' => $buildEntries('2026-12-11'),
];

$r = $submit($valid);
check('valid Fri..Thu week accepted', $r['errors'] === [], json_encode($r['errors']));
check('period display covers Fri..Thu', str_contains((string)$r['values']['weekly_period_display'], '11') && str_contains((string)$r['values']['weekly_period_display'], '17'), (string)$r['values']['weekly_period_display']);

$r = $submit(['weekly_period_start' => '2026-12-10', 'weekly_period_end' => '2026-12-16', 'daily_entries' => $buildEntries('2026-12-10')] + $valid);
check('Thursday start rejected', ($r['errors']['weekly_period_start'] ?? '') === 'Weekly period start must be a Friday.', json_encode($r['errors']));

$r = $submit(['weekly_period_end' => '2026-12-16'] + $valid);
check('wrong end date rejected', isset($r['errors']['weekly_period_end']), json_encode($r['errors']));

$r = $submit(['daily_entries' => $buildEntries('2026-12-11', 6)] + $valid);
check('six days rejected', isset($r['errors']['daily_entries']), json_encode($r['errors']));

$shifted = $buildEntries('2026-12-11');
$shifted[3]['date'] = '2026-12-20';
$r = $submit(['daily_entries' => $shifted] + $valid);
check('out-of-sequence date rejected', isset($r['errors']['daily_entries']), json_encode($r['errors']));

$blankDay = $buildEntries('2026-12-11');
$blankDay[6]['daily_description'] = '';
$r = $submit(['daily_entries' => $blankDay] + $valid);
check('incomplete Thursday rejected', isset($r['errors']['daily_entries']), json_encode($r['errors']));

// Document renders all seven days in order
$r = $submit($valid);
$content = $docx->render($appDir . '/resources/templates/' . $def['template'], $registry->buildPlaceholders('weekly', $r['values']), ['type' => 'weekly', 'values' => $r['values']]);
$tmp = tempnam(sys_get_temp_dir(), 'weekly_');
file_put_contents($tmp, $content);
$zip = new ZipArchive();
check('document renders', $zip->open($tmp) === true);
$text = preg_replace('/\s+/u', ' ', strip_tags(str_replace('</w:p>', "\n", (string)$zip->getFromName('word/document.xml'))));
$zip->close();
@unlink($tmp);
$positions = [];
foreach (['Friday', 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday'] as $i => $day) {
	$positions[] = mb_strpos($text, 'Forecast day ' . ($i + 1) . '.');
}
check('all seven forecasts printed', !in_array(false, $positions, true), json_encode($positions));
$sorted = $positions;
sort($sorted);
check('forecasts printed in Fri..Thu order', $positions === $sorted);
foreach (['Friday', 'Thursday'] as $day) {
	check("heading for $day printed", str_contains($text, $day), mb_substr($text, 0, 200));
}
check('summary printed', str_contains($text, 'A warm week with isolated thundershowers.'));

finish();
