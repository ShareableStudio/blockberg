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

namespace App\Auth;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\Auth\Middleware\Authentication;

/**
 * The Authentication middleware with UploadAuth, added to Blockberg's upload route in config/common/params.php.
 */
final class UploadAuthentication implements MiddlewareInterface
{
    private readonly Authentication $authentication;

    public function __construct(UploadAuth $method, ResponseFactoryInterface $responseFactory)
    {
        $this->authentication = new Authentication($method, $responseFactory, $method);
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        return $this->authentication->process($request, $handler);
    }
}
