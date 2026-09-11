<?php

namespace MCMailer\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Response;
use MCMailer\MCMailer;
use SplFileInfo;

class MCMailerTest extends TestCase
{
    public function testConstructorAndClientGettersSetters(): void
    {
        $mailer = new MCMailer('key-123', 'tenant-456', 'env-789');
        $this->assertInstanceOf(MCMailer::class, $mailer);
        $this->assertInstanceOf(\GuzzleHttp\ClientInterface::class, $mailer->getClient());

        $customClient = new Client();
        $mailer->setClient($customClient);
        $this->assertSame($customClient, $mailer->getClient());
    }

    public function testSendSuccess(): void
    {
        $history = [];
        $expectedResponse = (object)[
            'id' => 'msg_1001',
            'status' => 'sent'
        ];

        $mailer = $this->createMockMailer(
            [new Response(200, [], json_encode($expectedResponse))],
            $history,
            'my-api-key',
            'my-tenant-id',
            'production'
        );

        $result = $mailer->send('recipient@example.com', 'welcome_tpl', [
            'name' => 'Matias',
            'action_url' => 'https://example.com/activate'
        ]);

        $this->assertEquals($expectedResponse, $result);
        $this->assertCount(1, $history);

        $request = $history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame(
            MCMailer::BASE_URL . 'emails',
            (string)$request->getUri()
        );
        $this->assertSame(['my-api-key'], $request->getHeader('X-Api-Key'));
        $this->assertSame(['my-tenant-id'], $request->getHeader('X-Tenant-Id'));

        $body = (string)$request->getBody();
        $this->assertStringContainsString('name="email"', $body);
        $this->assertStringContainsString('recipient@example.com', $body);
        $this->assertStringContainsString('name="template"', $body);
        $this->assertStringContainsString('welcome_tpl', $body);
        $this->assertStringContainsString('name="environment"', $body);
        $this->assertStringContainsString('production', $body);
        $this->assertStringContainsString('name="vars[name]"', $body);
        $this->assertStringContainsString('Matias', $body);
        $this->assertStringContainsString('name="vars[action_url]"', $body);
        $this->assertStringContainsString('https://example.com/activate', $body);
    }

    public function testSendReturnsNullOnNon200Response(): void
    {
        $history = [];
        $mailer = $this->createMockMailer(
            [new Response(400, [], json_encode(['error' => 'Bad Request']))],
            $history
        );

        $result = $mailer->send('bad@example.com', 'welcome_tpl');

        $this->assertNull($result);
        $this->assertCount(1, $history);
    }

    public function testSendWithNestedVariables(): void
    {
        $history = [];
        $mailer = $this->createMockMailer(
            [new Response(200, [], json_encode(['success' => true]))],
            $history
        );

        $mailer->send('user@example.com', 'tpl', [
            'user' => [
                'name' => 'Alice',
                'address' => [
                    'city' => 'Buenos Aires',
                    'zip' => '1000'
                ]
            ]
        ]);

        $this->assertCount(1, $history);
        $body = (string)$history[0]['request']->getBody();

        $this->assertStringContainsString('name="vars[user][name]"', $body);
        $this->assertStringContainsString('Alice', $body);
        $this->assertStringContainsString('name="vars[user][address][city]"', $body);
        $this->assertStringContainsString('Buenos Aires', $body);
        $this->assertStringContainsString('name="vars[user][address][zip]"', $body);
        $this->assertStringContainsString('1000', $body);
    }

    public function testSendRawSuccess(): void
    {
        $history = [];
        $expectedResponse = (object)[
            'id' => 'raw_msg_2002',
            'status' => 'queued'
        ];

        $mailer = $this->createMockMailer(
            [new Response(200, [], json_encode($expectedResponse))],
            $history,
            'api-key-raw',
            'tenant-raw',
            'env-raw'
        );

        $result = $mailer->sendRaw(
            'raw@example.com',
            'Custom Subject',
            '<h1>Hello World</h1>',
            'Hello World'
        );

        $this->assertEquals($expectedResponse, $result);
        $this->assertCount(1, $history);

        $request = $history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame(
            MCMailer::BASE_URL . 'v2/emails/raws',
            (string)$request->getUri()
        );
        $this->assertSame(['api-key-raw'], $request->getHeader('X-Api-Key'));
        $this->assertSame(['tenant-raw'], $request->getHeader('X-Tenant-Id'));

        $body = (string)$request->getBody();
        $this->assertStringContainsString('name="email"', $body);
        $this->assertStringContainsString('raw@example.com', $body);
        $this->assertStringContainsString('name="subject"', $body);
        $this->assertStringContainsString('Custom Subject', $body);
        $this->assertStringContainsString('name="html"', $body);
        $this->assertStringContainsString('<h1>Hello World</h1>', $body);
        $this->assertStringContainsString('name="text_plain"', $body);
        $this->assertStringContainsString('Hello World', $body);
    }

    public function testSendRawReturnsNullOnServerError(): void
    {
        $history = [];
        $mailer = $this->createMockMailer(
            [new Response(500, [], json_encode(['error' => 'Server Error']))],
            $history
        );

        $result = $mailer->sendRaw('raw@example.com', 'Subject', '<p>Test</p>');

        $this->assertNull($result);
        $this->assertCount(1, $history);
    }

    public function testSendWithFilePathAttachment(): void
    {
        $history = [];
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_mcmailer_');
        file_put_contents($tmpFile, 'PDF invoice content simulated');

        try {
            $mailer = $this->createMockMailer(
                [new Response(200, [], json_encode(['success' => true]))],
                $history
            );

            $files = [
                [
                    'name' => 'invoice-2026.pdf',
                    'path' => $tmpFile
                ]
            ];

            $mailer->send('client@example.com', 'invoice_tpl', [], $files);

            $this->assertCount(1, $history);
            $body = (string)$history[0]['request']->getBody();

            $this->assertStringContainsString('name="files[]"', $body);
            $this->assertStringContainsString('filename="invoice-2026.pdf"', $body);
            $this->assertStringContainsString('PDF invoice content simulated', $body);
        } finally {
            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }
        }
    }

    public function testSendWithContentAttachment(): void
    {
        $history = [];
        $mailer = $this->createMockMailer(
            [new Response(200, [], json_encode(['success' => true]))],
            $history
        );

        $files = [
            [
                'name' => 'report.csv',
                'content' => "id,name\n1,Item A\n2,Item B"
            ]
        ];

        $mailer->send('client@example.com', 'report_tpl', [], $files);

        $this->assertCount(1, $history);
        $body = (string)$history[0]['request']->getBody();

        $this->assertStringContainsString('name="files[]"', $body);
        $this->assertStringContainsString('filename="report.csv"', $body);
        $this->assertStringContainsString("id,name\n1,Item A\n2,Item B", $body);
    }

    public function testSendWithSplFileInfoAttachment(): void
    {
        $history = [];
        $tmpDir = sys_get_temp_dir();
        $tmpFile = $tmpDir . DIRECTORY_SEPARATOR . 'document.txt';
        file_put_contents($tmpFile, 'SplFileInfo sample text');

        try {
            $mailer = $this->createMockMailer(
                [new Response(200, [], json_encode(['success' => true]))],
                $history
            );

            $files = [
                new SplFileInfo($tmpFile)
            ];

            $mailer->send('client@example.com', 'doc_tpl', [], $files);

            $this->assertCount(1, $history);
            $body = (string)$history[0]['request']->getBody();

            $this->assertStringContainsString('name="files[]"', $body);
            $this->assertStringContainsString('filename="document.txt"', $body);
            $this->assertStringContainsString('SplFileInfo sample text', $body);
        } finally {
            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }
        }
    }

    public function testSendWithMultipleMixedAttachments(): void
    {
        $history = [];
        $tmpFile1 = tempnam(sys_get_temp_dir(), 'test_mixed1_');
        $tmpFile2 = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sample_spl.txt';
        file_put_contents($tmpFile1, 'File 1 content');
        file_put_contents($tmpFile2, 'File 3 content');

        try {
            $mailer = $this->createMockMailer(
                [new Response(200, [], json_encode(['success' => true]))],
                $history
            );

            $files = [
                ['name' => 'file1.pdf', 'path' => $tmpFile1],
                ['name' => 'file2.txt', 'content' => 'File 2 inline content'],
                new SplFileInfo($tmpFile2)
            ];

            $mailer->send('multi@example.com', 'multi_tpl', [], $files);

            $this->assertCount(1, $history);
            $body = (string)$history[0]['request']->getBody();

            $this->assertStringContainsString('filename="file1.pdf"', $body);
            $this->assertStringContainsString('File 1 content', $body);
            $this->assertStringContainsString('filename="file2.txt"', $body);
            $this->assertStringContainsString('File 2 inline content', $body);
            $this->assertStringContainsString('filename="sample_spl.txt"', $body);
            $this->assertStringContainsString('File 3 content', $body);
        } finally {
            if (file_exists($tmpFile1)) {
                unlink($tmpFile1);
            }
            if (file_exists($tmpFile2)) {
                unlink($tmpFile2);
            }
        }
    }

    public function testParamsToMultipart(): void
    {
        $mailer = new MCMailer('key', 'tenant', 'env');

        $params = [
            'simple' => 'value',
            'nested' => [
                'level1' => 'val1',
                'level2' => [
                    'deep' => 'val2'
                ]
            ],
            'list' => ['first', 'second']
        ];

        $multipart = $mailer->paramsToMultipart($params);

        $expected = [
            ['name' => 'simple', 'contents' => 'value'],
            ['name' => 'nested[level1]', 'contents' => 'val1'],
            ['name' => 'nested[level2][deep]', 'contents' => 'val2'],
            ['name' => 'list[0]', 'contents' => 'first'],
            ['name' => 'list[1]', 'contents' => 'second']
        ];

        $this->assertEquals($expected, $multipart);
    }
}
