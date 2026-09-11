<?php

namespace MCMailer\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use MCMailer\MCMailer;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Create an MCMailer instance with a mocked HTTP client.
     *
     * @param array<int, Response|\Exception> $responses
     * @param array<int, array> $historyContainer
     * @param string $apiKey
     * @param string $tenantId
     * @param string $environmentId
     * @return MCMailer
     */
    protected function createMockMailer(
        array $responses = [],
        array &$historyContainer = [],
        string $apiKey = 'test-api-key',
        string $tenantId = 'test-tenant-id',
        string $environmentId = 'test-env-id'
    ): MCMailer {
        $mock = new MockHandler($responses);
        $handlerStack = HandlerStack::create($mock);

        $history = Middleware::history($historyContainer);
        $handlerStack->push($history);

        $client = new Client([
            'handler' => $handlerStack,
            'http_errors' => false,
        ]);

        $mailer = new MCMailer($apiKey, $tenantId, $environmentId);
        $mailer->setClient($client);

        return $mailer;
    }
}
