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
 * Registered native type descriptions, not an alternative type registry.
 */
interface IEntityTypeCatalog {
	/**
	 * @return array<int,array{type_id:int|string,lang_id:int|string,name:string,description:string|null}> Installed localized type descriptions. No writes.
	 */
	public function getTypeDescriptions(): array;
}
