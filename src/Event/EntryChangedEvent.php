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

namespace Base3\ResourceFoundation\Event;

/**
 * A committed native entry change, including peers whose relations changed.
 */
class EntryChangedEvent {

	/**
	 * @var list<int> Positive native IDs, including the primary entry.
	 */
	public readonly array $entryIds;

	/**
	 * @param string $sourceSystem Stable native source-system ID.
	 * @param string $operation created, updated or deleted (primary entry only).
	 * @param int $entryId Primary native entry ID.
	 * @param list<int> $relatedEntryIds Affected relation peers, not their content.
	 * @throws \InvalidArgumentException Invalid operation or native identity.
	 */
	public function __construct(
		public readonly string $sourceSystem,
		public readonly string $operation,
		public readonly int $entryId,
		array $relatedEntryIds = []
	) {
		if (!preg_match('/^[a-z0-9._-]{1,32}$/D', $sourceSystem)) {
			throw new \InvalidArgumentException('Invalid entry event source.');
		}
		if (!in_array(
			$operation,
			[
				'created',
				'updated',
				'deleted'
			],
			true
		)) throw new \InvalidArgumentException('Invalid entry event operation.');
		$ids = [$entryId, ...$relatedEntryIds];
		foreach ($ids as $id) {
			if (!is_int($id) || $id <= 0) throw new \InvalidArgumentException('Invalid entry event identity.');
		}
		$this->entryIds = array_values(array_unique($ids));
	}
}
