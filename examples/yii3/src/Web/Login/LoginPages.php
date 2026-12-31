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

namespace App\Web\Login;

use App\Auth\DemoIdentityRepository;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Http\Status;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\User\CurrentUser;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * A tiny login for the demo user, so the pages and the upload route can be behind authentication.
 */
final class LoginPages
{
    public function __construct(
        private readonly DemoIdentityRepository $users,
        private readonly CurrentUser $currentUser,
        private readonly WebViewRenderer $viewRenderer,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function login(ServerRequestInterface $request): ResponseInterface
    {
        $email = '';
        $error = null;
        if ($request->getMethod() === 'POST') {
            $body = (array) $request->getParsedBody();
            $email = (string) ($body['email'] ?? '');
            $user = $this->users->findByCredentials($email, (string) ($body['password'] ?? ''));
            if ($user !== null) {
                $this->currentUser->login($user);

                return $this->redirect('post/index');
            }
            $error = 'Wrong email or password.';
        }

        return $this->viewRenderer->render(__DIR__ . '/login', ['email' => $email, 'error' => $error]);
    }

    public function logout(): ResponseInterface
    {
        $this->currentUser->logout();

        return $this->redirect('login');
    }

    private function redirect(string $route): ResponseInterface
    {
        return $this->responseFactory->createResponse(Status::FOUND)
            ->withHeader('Location', $this->urlGenerator->generate($route));
    }
}
