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

namespace Base3\ResourceFoundation\Proxy;

use Base3\CoreFoundation\Microservice\Api\IMicroserviceConnector;
use Base3\ResourceFoundation\Api\IEntityDataService;
use RuntimeException;

class EntityDataProxy implements IEntityDataService {

	public function __construct(
		private readonly IMicroserviceConnector $entityDataService
	) {}

	// Implementation of IEntityDataService

	public function getEntries(array $options = []): array {
		$entries = $this->entityDataService->getEntries($options);
		if ($entries === null) {
			throw new RuntimeException("Entity data microservice did not return an entries result.");
		}
		return $entries;
	}

	public function getEntriesPage(array $options = []): array {
		$page = $this->entityDataService->getEntriesPage($options);
		if (!is_array($page) || !is_array($page['items'] ?? null) || !array_is_list($page['items'])
			|| !is_int($page['total'] ?? null) || $page['total'] < 0
			|| count($page['items']) > $page['total']) {
			throw new RuntimeException('Entity data microservice did not return a valid page result.');
		}
		foreach ($page['items'] as $row) {
			if (!is_array($row)) throw new RuntimeException('Entity data microservice did not return a valid page result.');
		}
		return $page;
	}

	public function getEntry(int|string $id, array $options = []): ?array {
		return $this->entityDataService->getEntry($id, $options);
	}

	public function createEntry(array $data): int|string {
		return $this->entityDataService->createEntry($data) ?? 0;
	}

	public function updateEntry(int|string $id, array $patch): int|string {
		return $this->entityDataService->updateEntry($id, $patch) ?? 0;
	}

	public function deleteEntry(int|string $id): bool {
		return $this->entityDataService->deleteEntry($id) ?? false;
	}
}
