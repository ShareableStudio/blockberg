<?php

/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

declare(strict_types=1);

namespace Blockberg\Yii3\Tests\Action;

use Blockberg\Yii3\Action\DenyUploads;
use HttpSoft\Message\ResponseFactory;
use HttpSoft\Message\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

final class DenyUploadsTest extends TestCase
{
    public function testAnswers403WithAnErrorTheEditorCanShowAndNeverRunsTheUpload(): void
    {
        $upload = $this->createMock(RequestHandlerInterface::class);
        $upload->expects(self::never())->method('handle');

        $response = (new DenyUploads(new ResponseFactory()))->process(new ServerRequest(), $upload);

        self::assertSame(403, $response->getStatusCode());
        self::assertSame('application/json; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        self::assertSame(
            ['error' => 'Uploads are not set up on this site yet. Ask the site administrator.'],
            json_decode((string) $response->getBody(), true),
        );
    }

    public function testTellsTheDeveloperInTheLogWhereToSetWhoMayUpload(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning')
            ->with(self::stringContains('blockberg/yii3.route.middlewares.auth'));

        (new DenyUploads(new ResponseFactory(), $logger))
            ->process(new ServerRequest(), self::createStub(RequestHandlerInterface::class));
    }
}
