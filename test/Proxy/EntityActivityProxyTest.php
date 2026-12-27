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
use Base3\ResourceFoundation\Proxy\EntityActivityProxy;
use RuntimeException;

final class EntityActivityProxyTest extends TestCase {

	public function testLogQueriesPassOptionsAndPreserveResults(): void {
		$connector = new RecordingEntityConnector();
		$connector->responses['getLogs'] = [['id' => 1, 'action' => 'create']];
		$proxy = new EntityActivityProxy($connector);
		$this->assertSame([['id' => 1, 'action' => 'create']], $proxy->getLogs('entry-1', ['limit' => 5]));
		$this->assertSame([['getLogs', ['entry-1', ['limit' => 5]]]], $connector->calls);
	}

	public function testCommentQueriesPreserveIdsAndReturnData(): void {
		$connector = new RecordingEntityConnector();
		$connector->responses['getComments'] = [['id' => 4, 'message' => 'hello']];
		$proxy = new EntityActivityProxy($connector);
		$this->assertSame([['id' => 4, 'message' => 'hello']], $proxy->getComments(9, ['includeArchived' => false]));
		$this->assertSame([['getComments', [9, ['includeArchived' => false]]]], $connector->calls);
	}

	public function testConfirmedEmptyLogAndCommentListsRemainEmpty(): void {
		$connector = new RecordingEntityConnector();
		$connector->responses = ['getLogs' => [], 'getComments' => []];
		$proxy = new EntityActivityProxy($connector);
		$this->assertSame([], $proxy->getLogs(1));
		$this->assertSame([], $proxy->getComments(2));
		$this->assertSame([['getLogs', [1, []]], ['getComments', [2, []]]], $connector->calls);
	}

	public function testUnconfirmedOrMalformedActivityReadsThrow(): void {
		foreach (['getLogs', 'getComments'] as $method) {
			foreach ([null, false, '', 'not json', 1, ['error' => 'Denied'], ['unexpected' => []], [false]] as $response) {
				$connector = new RecordingEntityConnector();
				$connector->responses[$method] = $response;
				$proxy = new EntityActivityProxy($connector);
				try {
					$proxy->$method(22);
					self::fail('Unconfirmed activity read accepted.');
				} catch (RuntimeException $exception) {
					self::assertNotSame('', $exception->getMessage());
				}
				self::assertSame([[$method, [22, []]]], $connector->calls);
			}
		}
	}

	public function testReadAuthorizationFailurePropagatesWithoutRetry(): void {
		foreach (['getLogs', 'getComments'] as $method) {
			$connector = new RecordingEntityConnector();
			$denied = new \Base3\ResourceFoundation\Exception\AccessDeniedException('Denied');
			$connector->failures[$method] = $denied;
			$proxy = new EntityActivityProxy($connector);
			try {
				$proxy->$method(22);
				self::fail('Denied read did not propagate.');
			} catch (\Base3\ResourceFoundation\Exception\AccessDeniedException $exception) {
				self::assertSame($denied, $exception);
			}
			self::assertSame([[$method, [22, []]]], $connector->calls);
		}
	}

	public function testOptionalAuthorNameIsPassedWithoutASecondLookup(): void {
		$connector = new RecordingEntityConnector();
		$rows = [['id' => 1, 'user_id' => 42, 'fullname' => 'Synthetic author'],
			['id' => 2, 'user_id' => 999, 'fullname' => null]];
		$connector->responses = ['getLogs' => $rows, 'getComments' => $rows];
		$proxy = new EntityActivityProxy($connector);
		self::assertSame($rows, $proxy->getLogs(22, ['loadfullname' => true]));
		self::assertSame($rows, $proxy->getComments(22, ['loadfullname' => true]));
		self::assertSame([['getLogs', [22, ['loadfullname' => true]]],
			['getComments', [22, ['loadfullname' => true]]]], $connector->calls);
	}

	public function testSummaryUsesOneNativeOperationAndConfirmsEmptyAndMissingAuthors(): void {
		$connector = new RecordingEntityConnector();
		$proxy = new EntityActivityProxy($connector);
		$empty = ['entry_id' => 'entry-1', 'comment_count' => 0, 'created' => null, 'lastchanged' => null];
		$connector->responses['getActivitySummary'] = $empty;
		self::assertSame($empty, $proxy->getActivitySummary('entry-1'));
		$populated = [
			'entry_id' => 22, 'comment_count' => 3,
			'created' => ['datetime' => '2025-01-01 01:00:00', 'fullname' => null],
			'lastchanged' => ['datetime' => '2025-01-02 01:00:00', 'fullname' => 'Synthetic author']
		];
		$connector->responses['getActivitySummary'] = $populated;
		self::assertSame($populated, $proxy->getActivitySummary(22));
		self::assertSame([['getActivitySummary', ['entry-1']], ['getActivitySummary', [22]]], $connector->calls);
	}

	public function testSummaryFailuresCannotBecomeSuccessfulEmptySummaries(): void {
		$valid = ['entry_id' => 22, 'comment_count' => 0, 'created' => null, 'lastchanged' => null];
		foreach ([null, false, [], ['error' => 'Denied'],
			['entry_id' => 23] + $valid, ['entry_id' => []] + $valid,
			['comment_count' => -1] + $valid, ['comment_count' => '0'] + $valid,
			['created' => []] + $valid, ['created' => ['datetime' => '2025-01-01', 'fullname' => []]] + $valid,
			['lastchanged' => ['datetime' => '', 'fullname' => null]] + $valid,
			['created' => ['datetime' => '2025-01-01']] + $valid,
			array_diff_key($valid, ['created' => true]) + ['unexpected' => null],
			$valid + ['extra' => true]] as $response) {
			$connector = new RecordingEntityConnector();
			$connector->responses['getActivitySummary'] = $response;
			$proxy = new EntityActivityProxy($connector);
			try {
				$proxy->getActivitySummary(22);
				self::fail('Unconfirmed summary accepted.');
			} catch (RuntimeException $exception) {
				self::assertNotSame('', $exception->getMessage());
			}
			self::assertSame([['getActivitySummary', [22]]], $connector->calls);
		}
	}

	public function testSummaryDenialIsPropagatedWithoutRetry(): void {
		$connector = new RecordingEntityConnector();
		$denied = new \Base3\ResourceFoundation\Exception\AccessDeniedException('Denied');
		$connector->failures['getActivitySummary'] = $denied;
		try {
			(new EntityActivityProxy($connector))->getActivitySummary(22);
			self::fail('Denied summary accepted.');
		} catch (\Base3\ResourceFoundation\Exception\AccessDeniedException $exception) {
			self::assertSame($denied, $exception);
		}
		self::assertSame([['getActivitySummary', [22]]], $connector->calls);
	}

	public function testAddCommentKeepsParentAndReturnsRemoteId(): void {
		$connector = new RecordingEntityConnector();
		$connector->responses['addComment'] = 'comment-7';
		$proxy = new EntityActivityProxy($connector);
		$this->assertSame('comment-7', $proxy->addComment(15, 'reply', 4));
		$this->assertSame([['addComment', [15, 'reply', 4]]], $connector->calls);
	}

	public function testMissingCommentIdFallsBackToZero(): void {
		$connector = new RecordingEntityConnector();
		$proxy = new EntityActivityProxy($connector);
		$this->assertSame(0, $proxy->addComment(15, 'first'));
		$this->assertSame([['addComment', [15, 'first', null]]], $connector->calls);
	}

	public function testLogAndCommentMutationsAreForwardedInOrder(): void {
		$connector = new RecordingEntityConnector();
		$proxy = new EntityActivityProxy($connector);
		$proxy->addLog('entry', 'read', 11);
		$proxy->updateComment(27, 'revised');
		$proxy->deleteComment('comment-28');
		$this->assertSame([
			['addLog', ['entry', 'read', 11]],
			['updateComment', [27, 'revised']],
			['deleteComment', ['comment-28']]
		], $connector->calls);
	}

	public function testConnectorFailureIsNotConvertedToSuccess(): void {
		$connector = new RecordingEntityConnector();
		$connector->failures['addComment'] = new RuntimeException('write failed');
		$proxy = new EntityActivityProxy($connector);
		$this->expectException(RuntimeException::class);
		$proxy->addComment(1, 'cannot save');
	}
}

require_once __DIR__ . '/RecordingEntityConnector.php';
