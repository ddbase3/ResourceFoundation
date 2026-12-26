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

class FakeEntityDataConnector implements IMicroserviceConnector {

	public ?array $entriesResult = null;
	public ?array $pageResult = null;
	public ?array $entryResult = null;
	public int|string|null $createResult = null;
	public int|string|null $updateResult = null;
	public ?bool $deleteResult = null;

	public ?string $lastCall = null;
	public array $lastArgs = [];

	public function getMicroserviceUrl() {
		return 'fake://entity-data';
	}

	public function getEntries(array $options = []): ?array {
		$this->lastCall = 'getEntries';
		$this->lastArgs = [$options];
		return $this->entriesResult;
	}

	public function getEntriesPage(array $options = []): ?array {
		$this->lastCall = 'getEntriesPage';
		$this->lastArgs = [$options];
		return $this->pageResult;
	}

	public function getEntry(int|string $id, array $options = []): ?array {
		$this->lastCall = 'getEntry';
		$this->lastArgs = [$id, $options];
		return $this->entryResult;
	}

	public function createEntry(array $data): int|string|null {
		$this->lastCall = 'createEntry';
		$this->lastArgs = [$data];
		return $this->createResult;
	}

	public function updateEntry(int|string $id, array $patch): int|string|null {
		$this->lastCall = 'updateEntry';
		$this->lastArgs = [$id, $patch];
		return $this->updateResult;
	}

	public function deleteEntry(int|string $id): ?bool {
		$this->lastCall = 'deleteEntry';
		$this->lastArgs = [$id];
		return $this->deleteResult;
	}
}
