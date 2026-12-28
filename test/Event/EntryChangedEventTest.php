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

namespace Base3\ResourceFoundation\Test\Event;

use Base3\ResourceFoundation\Event\EntryChangedEvent;
use PHPUnit\Framework\TestCase;

final class EntryChangedEventTest extends TestCase {

	public function testSourceAndUniquePeersArePreserved(): void {
		$event = new EntryChangedEvent('xrm', 'updated', 7, [9, 7, 9]);
		self::assertSame('xrm', $event->sourceSystem);
		self::assertSame('updated', $event->operation);
		self::assertSame(7, $event->entryId);
		self::assertSame([7, 9], $event->entryIds);
	}

	public function testInvalidSourceIsRejected(): void {
		$this->expectException(\InvalidArgumentException::class);
		new EntryChangedEvent('', 'updated', 7);
	}
}
