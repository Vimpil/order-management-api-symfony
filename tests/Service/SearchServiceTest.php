<?php

namespace App\Tests\Service;

use App\Service\SearchService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class SearchServiceTest extends TestCase
{
    public function testAFailedSearchDoesNotTellTheClientWhereTheSearchServerIs(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        // Nothing listens on port 1, so the request fails at once.
        $result = (new SearchService('127.0.0.1', 1, $logger))->searchOrders('tile');

        $this->assertSame('Search is temporarily unavailable.', $result['error']);
        $this->assertSame([], $result['hits']);
    }
}
