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

namespace Base3\ResourceFoundation\Test\Model;

use Base3\ResourceFoundation\Model\EntityFieldPolicy;
use PHPUnit\Framework\TestCase;

final class EntityFieldPolicyTest extends TestCase {

	public function testSensitiveKeysAreRemovedRecursivelyWithoutChangingOtherValues(): void {
		$input = (object)['name' => 'Example', 'Password' => 'hidden', 'nested' => [
			(object)['api_key' => 'hidden', 'value' => 2],
			(object)['privateKey' => 'hidden', 'flag' => false]
		]];
		self::assertSame('{"name":"Example","nested":[{"value":2},{"flag":false}]}',
			json_encode(EntityFieldPolicy::redactJson($input), JSON_THROW_ON_ERROR));
		self::assertFalse(EntityFieldPolicy::allowedMetadataKey('credential_id'));
		self::assertTrue(EntityFieldPolicy::allowedMetadataKey('category'));
	}
}
