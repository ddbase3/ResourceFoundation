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
 * Provides log and comment access for entities.
 * Backend authorization applies to the actual entity and current actor.
 * A successful empty read returns []; an unconfirmed read must not be
 * represented as an empty successful result.
 */
interface IEntityActivityService {

	/**
	 * Returns log rows for an entity.
	 *
	 * @param int|string $entryId Entity identifier
	 * @param array<string,mixed> $options Backend-specific options such as limit or reverse.
	 *   If supported by the backend, loadfullname=true includes the stored author display name.
	 * @return array<int,array<string,mixed>> Log rows, optionally including nullable fullname.
	 * @throws \RuntimeException On denied or unconfirmed read.
	 */
	public function getLogs(int|string $entryId, array $options = []): array;

	/**
	 * Returns a bounded activity summary for the requested entity and current actor.
	 * The earliest native creation action and latest non-read action are selected
	 * in chronological order, with the native log ID breaking timestamp ties.
	 * All comments, including replies, are counted without loading comment bodies.
	 * Missing matching log rows are null; an absent author name is null.
	 * The operation is read-only and requires the same native view authorization
	 * as getLogs and getComments. It must not infer activity from entity timestamps.
	 * @param int|string $entryId Entity identifier, echoed in the result.
	 * @return array{entry_id:int|string,comment_count:int,created:?array{datetime:string,fullname:?string},lastchanged:?array{datetime:string,fullname:?string}}
	 *   Confirmed summary; zero comments and two null log projections are valid.
	 *   The count is nonnegative; timestamps use the backend's native format.
	 * @throws \RuntimeException On denied, unsupported or unconfirmed read.
	 * @throws \InvalidArgumentException If the identifier is not valid for the backend.
	 */
	public function getActivitySummary(int|string $entryId): array;

	/**
	 * Adds one log entry for trusted native callers, where supported.
	 * Remote callers must not be able to fabricate native audit history.
	 * @param int|string $entryId Entity identifier.
	 * @param string $action Native action.
	 * @param int|null $userId Trusted native user identifier, if supported.
	 * @return void
	 * @throws \RuntimeException When the operation or actor is not authorized.
	 */
	public function addLog(int|string $entryId, string $action, ?int $userId = null): void;

	/**
	 * Returns comment rows for an entity.
	 *
	 * @param int|string $entryId Entity identifier
	 * @param array<string,mixed> $options Backend-specific options such as limit or parent_id.
	 *   If supported by the backend, loadfullname=true includes the stored author display name.
	 * @return array<int,array<string,mixed>> Comment rows, optionally including nullable fullname.
	 * @throws \RuntimeException On denied or unconfirmed read.
	 */
	public function getComments(int|string $entryId, array $options = []): array;

	/** Adds one comment and returns its identifier. */
	public function addComment(int|string $entryId, string $comment, ?int $parentId = null): int|string;

	/** Updates a comment body. */
	public function updateComment(int|string $commentId, string $comment): void;

	/** Deletes a comment. */
	public function deleteComment(int|string $commentId): void;
}
