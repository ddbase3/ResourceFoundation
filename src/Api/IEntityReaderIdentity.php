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
 * Native reader identities for an existing entity index prefilter. They are
 * candidate filters only, never permission decisions. Every returned entry
 * still requires the authoritative actor-scoped entry read authorization.
 */
interface IEntityReaderIdentity {

	/**
	 * @param bool $includePublic Include the public reader identity where applicable.
	 * @return list<int> Positive native user identifiers for the current trusted actor.
	 * @throws \Throwable On unavailable identity or failed membership lookup.
	 * Does not accept a caller-selected actor or mutate membership.
	 */
	public function getCurrentUserIds(bool $includePublic = true): array;

	/**
	 * @param bool $includeDefault Include the default group where applicable.
	 * @return list<int> Positive native group identifiers for the current trusted actor.
	 * @throws \Throwable On unavailable identity or failed membership lookup.
	 * Does not accept a caller-selected actor or mutate membership.
	 */
	public function getCurrentGroupIds(bool $includeDefault = true): array;
}
