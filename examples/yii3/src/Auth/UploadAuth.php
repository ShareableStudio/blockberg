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
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\Auth\AuthenticationMethodInterface;
use Yiisoft\Auth\IdentityInterface;
use Yiisoft\User\CurrentUser;

/**
 * Authentication of the editor's upload route: the same session login as the pages (yiisoft/user), but a guest
 * gets a 401 JSON answer the editor can show, instead of WebAuth's redirect to the login page.
 */
final class UploadAuth implements AuthenticationMethodInterface, RequestHandlerInterface
{
    public function __construct(
        private readonly CurrentUser $currentUser,
        private readonly ResponseFactoryInterface $responseFactory,
    ) {
    }

    public function authenticate(ServerRequestInterface $request): ?IdentityInterface
    {
        return $this->currentUser->isGuest() ? null : $this->currentUser->getIdentity();
    }

    public function challenge(ResponseInterface $response): ResponseInterface
    {
        return $response;
    }

    /**
     * The failure response of the Authentication middleware.
     */
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $response = $this->responseFactory->createResponse(401)
            ->withHeader('Content-Type', 'application/json; charset=UTF-8');
        $response->getBody()->write('{"error":"Your session has ended. Log in again, then retry the upload."}');

        return $response;
    }
}
