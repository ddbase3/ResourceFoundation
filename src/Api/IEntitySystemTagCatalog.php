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
 * Native structural system-tag definitions. Entry objects of type tag are not system tags.
 */
interface IEntitySystemTagCatalog {
	/**
	 * @return array<int,array{tag:string,scope:string}> All explicit tag-to-scope assignments. No entry contents or grants.
	 */
	public function getTagScopeAssignments(): array;
	/**
	 * Returns definitions and explicit structural assignments, including tags without descriptions.
	 * @return array<string,array{tag:string,description:?string,modules:array,scopes:array}>
	 */
	public function getSystemTagDefinitions(): array;

	/**
	 * Validates exact existing structural tags, including undescribed tags on readable entries.
	 * @param string[] $tags Exact native tag names.
	 * @return void
	 * @throws \InvalidArgumentException For an unknown tag.
	 */
	public function requireKnownSystemTags(array $tags): void;
}
