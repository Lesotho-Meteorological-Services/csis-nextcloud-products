<?php

declare(strict_types=1);

namespace OCA\CSISProducts\Service;

/**
 * E-10: presentation format for temperatures in generated products.
 *
 * Whole degrees are shown with at least two digits and the sign first:
 * 5 → "05", -2 → "−02", 0 → "00", 24 → "24", 5.5 → "05.5".
 *
 * Only for display. Stored values, validation and any API or CAP payloads keep
 * plain, unpadded numbers.
 */
final class TemperatureFormatter {
	/** U+2212 MINUS SIGN, the typographic minus used in the register's examples (−02). */
	public const MINUS = "\u{2212}";

	public static function format(string|int|float $value): string {
		$raw = trim((string)$value);
		// Accept a typographic minus or en dash typed or pasted by the forecaster.
		$normalized = preg_replace('/^[\x{2212}\x{2013}]/u', '-', $raw) ?? $raw;

		if (preg_match('/^([+-]?)(\d+)(?:\.(\d+))?$/', $normalized, $parts) !== 1) {
			// Not a plain number: leave it exactly as entered rather than guess.
			return $raw;
		}

		[, $sign, $integer, $fraction] = $parts + [3 => ''];
		$integer = ltrim($integer, '0');
		$fraction = rtrim($fraction, '0');

		$display = str_pad($integer, 2, '0', STR_PAD_LEFT);
		if ($fraction !== '') {
			$display .= '.' . $fraction;
		}

		$isZero = $integer === '' && $fraction === '';
		return ($sign === '-' && !$isZero ? self::MINUS : '') . $display;
	}
}
