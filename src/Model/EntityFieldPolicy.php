<?php declare(strict_types=1);

/***********************************************************************
 * This file is part of ResourceFoundation for BASE3 Framework.
 *
 * ResourceFoundation extends the BASE3 framework with a unified API
 * foundation for resource access, entity management, and file storage.
 * It provides shared interfaces for extensible data backends.
 *
 * Developed by Daniel Dahme
 * Licensed under GPL-3.0
 * https://www.gnu.org/licenses/gpl-3.0.en.html
 *
 * https://base3.de/v/resourcefoundation
 * https://github.com/ddbase3/ResourceFoundation
 **********************************************************************/

namespace Base3\ResourceFoundation\Model;

/**
 * Shared entity field vocabulary and sensitive metadata-key policy.
 * Backend schema restrictions and read authorization still apply independently.
 */
final class EntityFieldPolicy {

	public const TEXT_TYPES = ['string', 'text', 'varchar', 'char'];
	public const NUMERIC_TYPES = ['integer', 'int', 'float', 'double', 'decimal', 'number'];
	public const DATE_TYPES = ['date', 'datetime', 'timestamp', 'time'];

	public const PROTECTED_METADATA_KEY_PATTERN = 'password|passwd|secret|token|private.?key|credential|api.?key';

	/**
	 * @param string $name Exact metadata or field key.
	 * @return bool Whether the key is not reserved as credential-related.
	 */
	public static function allowedMetadataKey(string $name): bool {
		return preg_match('/' . self::PROTECTED_METADATA_KEY_PATTERN . '/i', $name) !== 1;
	}

	/**
	 * Recursively remove protected keys without changing permitted scalar values.
	 * @param mixed $value JSON-compatible value.
	 * @return mixed Redacted object, list or scalar.
	 */
	public static function redactJson(mixed $value): mixed {
		if (is_object($value) || (is_array($value) && !array_is_list($value))) {
			$out = new \stdClass();
			foreach ((array)$value as $key => $child) if (self::allowedMetadataKey((string)$key)) $out->{(string)$key} = self::redactJson($child);
			return $out;
		}
		if (is_array($value)) return array_map([self::class, 'redactJson'], $value);
		return is_scalar($value) || $value === null ? $value : null;
	}
}
