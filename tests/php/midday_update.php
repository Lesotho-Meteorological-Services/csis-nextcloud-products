<?php

declare(strict_types=1);

// E-07 Mid-day weather update: name, filename and printed title.
// Run with tests/php/run.sh.

require_once __DIR__ . '/bootstrap.php';

use OCA\CSISProducts\Service\DocxTemplateService;
use OCA\CSISProducts\Service\StructuredProductRegistry;

$registry = \OCP\Server::get(StructuredProductRegistry::class);
$docx = \OCP\Server::get(DocxTemplateService::class);
$appDir = dirname((new ReflectionClass(StructuredProductRegistry::class))->getFileName(), 3);

$def = $registry->get('two_day');
check('internal type key unchanged (two_day)', $def !== null && $def['type'] === 'two_day');
check('label is "Mid-day Weather Update"', $def['label'] === 'Mid-day Weather Update', $def['label']);
check('subtitle uses new name', $def['subtitle'] === 'Complete the required fields to generate the mid-day weather update.', $def['subtitle']);
check('template unchanged (722A)', $def['template'] === '722A_Two Day Forecast.docx');

// No user-facing text in the definition still says "two day"
$userText = [];
array_walk_recursive($def, function ($v, $k) use (&$userText) {
	if (is_string($v) && in_array($k, ['label', 'subtitle', 'title', 'description', 'helperText', 'placeholder', 'emptyText'], true)) {
		$userText[] = $v;
	}
});
$stale = array_values(array_filter($userText, fn ($t) => preg_match('/two[ -]?day/i', $t)));
check('no user-facing "two day" text left in the form', $stale === [], implode(' | ', $stale));

// Same fields as before (content and coverage unchanged)
$fieldNames = array_column($def['fields'], 'name');
check('fields unchanged', $fieldNames === ['issue_date', 'forecast_valid_until_date', 'forecast_valid_until_time', 'today_date', 'today_description_english', 'tomorrow_date', 'tomorrow_description_english', 'kajeno_date', 'kajeno_description_sesotho', 'hosane_date', 'hosane_description_sesotho', 'temperature_table'], implode(',', $fieldNames));

// Valid submission -> document title and filename
$values = [
	'issue_date' => '2026-12-10',
	'forecast_valid_until_date' => '2026-12-11',
	'forecast_valid_until_time' => '12:00',
	'today_date' => '2026-12-10',
	'today_description_english' => 'Partly cloudy and warm.',
	'tomorrow_date' => '2026-12-11',
	'tomorrow_description_english' => 'Isolated afternoon showers.',
	'kajeno_date' => '2026-12-10',
	'kajeno_description_sesotho' => 'Ho tla ba le maru a fokolang.',
	'hosane_date' => '2026-12-11',
	'hosane_description_sesotho' => 'Ho ka ba le lipula tse fokolang.',
	'temperature_table' => [['area' => 'Maseru', 'max_this_afternoon' => '27', 'min_tonight' => '12', 'max_tomorrow' => '28', 'min_tomorrow' => '13']],
];
$r = $registry->normalizeAndValidate($def, $values);
check('valid submission accepted', $r['errors'] === [], json_encode($r['errors']));
check('document_title is "Mid-day Weather Update"', ($r['values']['document_title'] ?? '') === 'Mid-day Weather Update');
$base = $registry->buildFilenameBase('two_day', $r['values']);
check('filename is Mid-day_Weather_Update_<date>', str_starts_with($base, 'Mid-day_Weather_Update_') && str_contains($base, '2026'), $base);

// Quick-create controller uses the new filename too
$ctrl = file_get_contents($appDir . '/lib/Controller/ForecastController.php');
check('quick-create filename uses new name', str_contains($ctrl, "'Mid-day_Weather_Update_' . \$now->format('Y-m-d')"));

// Document still renders with the same content (no title added to the body)
$content = $docx->render($appDir . '/resources/templates/' . $def['template'], $registry->buildPlaceholders('two_day', $r['values']), ['type' => 'two_day', 'values' => $r['values']]);
$tmp = tempnam(sys_get_temp_dir(), 'e07_');
file_put_contents($tmp, $content);
$zip = new ZipArchive();
check('document renders', $zip->open($tmp) === true);
$docXml = (string)$zip->getFromName('word/document.xml');
$text = preg_replace('/\s+/u', ' ', strip_tags(str_replace('</w:p>', "\n", $docXml)));
$header = strip_tags((string)$zip->getFromName('word/header1.xml'));
$zip->close();
@unlink($tmp);
check('body issue line unchanged', str_contains($text, 'Weather Forecast Valid Until: 11th December 2026 at 12:00'), mb_substr($text, 0, 120));
check('body content filled', str_contains($text, 'Partly cloudy and warm.') && str_contains($text, 'Ho ka ba le lipula tse fokolang.'));
check('header form number unchanged (722A)', str_contains($header, 'Form No. 722A'));

// Printed title (LMS decision: yes)
check('placeholders carry document_title', ($registry->buildPlaceholders('two_day', $r['values'])['document_title'] ?? '') === 'Mid-day Weather Update');
$dom = new DOMDocument();
$dom->loadXML($docXml);
$xp = new DOMXPath($dom);
$xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
$paras = $xp->query('//w:body/w:p');
$first = $paras->item(0);
check('first paragraph is the title', trim($first->textContent) === 'MID-DAY WEATHER UPDATE', trim($first->textContent));
check('title is centred', $xp->query('./w:pPr/w:jc[@w:val="center"]', $first)->length === 1);
check('title is bold Times New Roman 14pt', $xp->query('./w:r/w:rPr/w:b', $first)->length === 1 && $xp->query('./w:r/w:rPr/w:rFonts[@w:ascii="Times New Roman"]', $first)->length === 1 && $xp->query('./w:r/w:rPr/w:sz[@w:val="28"]', $first)->length === 1);
check('issue line follows the title', str_starts_with(trim($paras->item(1)->textContent), 'Date of Issue:'), trim($paras->item(1)->textContent));
check('title appears exactly once', substr_count($text, 'MID-DAY WEATHER UPDATE') === 1);

finish();
