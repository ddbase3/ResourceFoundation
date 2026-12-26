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

namespace Base3\ResourceFoundation\Api;

/**
 * Generic interface for accessing and managing data entities.
 * Provides basic CRUD operations and supports optional loading parameters
 * for partial or lazy data retrieval.
 */
interface IEntityDataService {

	/**
	 * Returns a list of entities based on the given options.
	 * Options may include filters, sorting, or loading instructions.
	 * A successful query with no matches returns an empty array. Implementations
	 * must not substitute an empty array for an unavailable or failed result.
	 * A query is complete according to its requested filter and pagination
	 * options; authorization restrictions are determined by the active backend.
	 *
	 * @param array $options Query or loading options
	 * @return array List of entities as associative arrays; [] only for successful empty queries
	 * @throws \RuntimeException If no trustworthy query result can be obtained
	 */
	public function getEntries(array $options = []): array;

	/**
	 * Returns one bounded page of the same actor-visible entity selection as
	 * getEntries(), together with its total before pagination.
	 * The result uses the same filters, profile, access restrictions, ordering
	 * and field loading instructions; the total counts distinct matching
	 * entities before limit and offset. A backend must not infer the total
	 * from a partial list or conceal an unavailable count as zero.
	 * limitcount is an integer from 1 to 100 (default 50); limitoffset is an
	 * integer from 0 to 10000000 (default 0). The backend provides a stable
	 * order with an identifier tiebreaker. When loadtypename is true, the
	 * row includes typename (the localized type label, null if not available).
	 * No writes or persistent state changes. Concurrent changes across
	 * requests may alter subsequent pages.
	 *
	 * @param array $options Query/load options as for getEntries, including page bounds.
	 * @return array{items:array,total:int} Native entity rows and pre-pagination total.
	 * @throws \InvalidArgumentException Invalid or unsupported query/page options.
	 * @throws \RuntimeException If the backend cannot supply a trustworthy page and total.
	 */
	public function getEntriesPage(array $options = []): array;

	/**
	 * Returns a single entity by its identifier.
	 * Can include options for lazy-loading related data (e.g. tags, relations).
	 *
	 * @param int|string $id Entity identifier
	 * @param array $options Loading options
	 * @return array|null Entity data or null if not found
	 */
	public function getEntry(int|string $id, array $options = []): ?array;

	/**
	 * Creates a new entity based on the provided data.
	 *
	 * @param array $data Entity data to create
	 * @return int|string ID of the created entity
	 */
	public function createEntry(array $data): int|string;

	/**
	 * Updates an existing entity by applying the provided patch.
	 * Fields not present in $patch must not be overwritten.
	 * Explicit null values in $patch mean deletion/unset (implementation-defined per field/table).
	 *
	 * @param int|string $id Entity identifier
	 * @param array $patch Partial entity data to apply
	 * @return int|string ID of the updated entity
	 */
	public function updateEntry(int|string $id, array $patch): int|string;

	/**
	 * Deletes an entity by its identifier.
	 *
	 * @param int|string $id Entity identifier
	 * @return bool True on success, false otherwise
	 */
	public function deleteEntry(int|string $id): bool;
}
