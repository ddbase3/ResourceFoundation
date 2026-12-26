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

namespace Base3\ResourceFoundation\Test\Proxy;

use PHPUnit\Framework\TestCase;
use Base3\ResourceFoundation\Proxy\EntityDataProxy;
use Base3\CoreFoundation\Microservice\Api\IMicroserviceConnector;

class EntityDataProxyTest extends TestCase {

	public function testGetEntriesDelegatesSuccessfulQueries(): void {
		$conn = new FakeEntityDataConnector();
		$proxy = new EntityDataProxy($conn);

		$conn->entriesResult = [];
		$out = $proxy->getEntries(['limit' => 10]);

		$this->assertSame('getEntries', $conn->lastCall);
		$this->assertSame([['limit' => 10]], $conn->lastArgs);
		$this->assertSame([], $out);

		$conn->entriesResult = [['id' => 1], ['id' => 2]];
		$out = $proxy->getEntries();

		$this->assertSame([['id' => 1], ['id' => 2]], $out);
	}

	public function testGetEntriesRejectsMissingMicroserviceResult(): void {
		$conn = new FakeEntityDataConnector();
		$proxy = new EntityDataProxy($conn);

		$conn->entriesResult = null;
		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage('did not return an entries result');
		$proxy->getEntries(['type' => 'file']);
	}

	public function testGetEntriesPageDelegatesAndPreservesEmptyPageWithTotal(): void {
		$conn = new FakeEntityDataConnector();
		$proxy = new EntityDataProxy($conn);
		$options = ['limitcount' => 10, 'limitoffset' => 100, 'alloc' => 42];
		$conn->pageResult = ['items' => [], 'total' => 87];
		self::assertSame($conn->pageResult, $proxy->getEntriesPage($options));
		self::assertSame('getEntriesPage', $conn->lastCall);
		self::assertSame([$options], $conn->lastArgs);
		$conn->pageResult = ['items' => [['id' => 41]], 'total' => 87];
		self::assertSame($conn->pageResult, $proxy->getEntriesPage(['limitcount' => 1]));
	}

	public function testGetEntriesPageRejectsMissingOrInvalidResult(): void {
		$conn = new FakeEntityDataConnector();
		$proxy = new EntityDataProxy($conn);
		foreach ([null, [], ['items' => [], 'total' => -1], ['items' => [], 'total' => '0'],
			['items' => [4 => ['id' => 41]], 'total' => 1], ['items' => [['id' => 41]], 'total' => 0]] as $invalid) {
			$conn->pageResult = $invalid;
			try {
				$proxy->getEntriesPage();
				self::fail('Invalid native page was accepted.');
			} catch (\RuntimeException $exception) {
				self::assertStringContainsString('valid page result', $exception->getMessage());
			}
		}
	}

	public function testGetEntryDelegates(): void {
		$conn = new FakeEntityDataConnector();
		$proxy = new EntityDataProxy($conn);

		$conn->entryResult = ['id' => 7];
		$out = $proxy->getEntry(7, ['fields' => ['id']]);

		$this->assertSame('getEntry', $conn->lastCall);
		$this->assertSame([7, ['fields' => ['id']]], $conn->lastArgs);
		$this->assertSame(['id' => 7], $out);

		$conn->entryResult = null;
		$out = $proxy->getEntry('abc');

		$this->assertNull($out);
	}

	public function testCreateEntryDelegatesAndFallsBackToZero(): void {
		$conn = new FakeEntityDataConnector();
		$proxy = new EntityDataProxy($conn);

		$conn->createResult = null;
		$out = $proxy->createEntry(['name' => 'x']);

		$this->assertSame('createEntry', $conn->lastCall);
		$this->assertSame([['name' => 'x']], $conn->lastArgs);
		$this->assertSame(0, $out);

		$conn->createResult = 42;
		$out = $proxy->createEntry(['name' => 'y']);

		$this->assertSame('createEntry', $conn->lastCall);
		$this->assertSame([['name' => 'y']], $conn->lastArgs);
		$this->assertSame(42, $out);
	}

	public function testUpdateEntryDelegatesAndFallsBackToZero(): void {
		$conn = new FakeEntityDataConnector();
		$proxy = new EntityDataProxy($conn);

		$conn->updateResult = null;
		$out = $proxy->updateEntry(7, ['name' => 'x']);

		$this->assertSame('updateEntry', $conn->lastCall);
		$this->assertSame([7, ['name' => 'x']], $conn->lastArgs);
		$this->assertSame(0, $out);

		$conn->updateResult = 99;
		$out = $proxy->updateEntry('abc', ['name' => 'y']);

		$this->assertSame('updateEntry', $conn->lastCall);
		$this->assertSame(['abc', ['name' => 'y']], $conn->lastArgs);
		$this->assertSame(99, $out);
	}

	public function testDeleteEntryDelegatesAndFallsBackToFalse(): void {
		$conn = new FakeEntityDataConnector();
		$proxy = new EntityDataProxy($conn);

		$conn->deleteResult = null;
		$out = $proxy->deleteEntry(123);

		$this->assertSame('deleteEntry', $conn->lastCall);
		$this->assertSame([123], $conn->lastArgs);
		$this->assertFalse($out);

		$conn->deleteResult = true;
		$out = $proxy->deleteEntry('abc');

		$this->assertTrue($out);
	}
}

require_once __DIR__ . '/FakeEntityDataConnector.php';
