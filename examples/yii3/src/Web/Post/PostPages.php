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

namespace App\Web\Post;

use App\Post\PostRepository;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Http\Status;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The post pages: list, new, edit, show. The form uses Blockberg's BlockbergInput widget, the show page its
 * BlockbergContent widget (see the templates).
 */
final class PostPages
{
    public function __construct(
        private readonly PostRepository $posts,
        private readonly WebViewRenderer $viewRenderer,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function index(): ResponseInterface
    {
        return $this->viewRenderer->render(__DIR__ . '/index', ['posts' => $this->posts->all()]);
    }

    public function show(CurrentRoute $route): ResponseInterface
    {
        $post = $this->posts->find((int) $route->getArgument('id'));
        if ($post === null) {
            return $this->responseFactory->createResponse(Status::NOT_FOUND);
        }

        return $this->viewRenderer->render(__DIR__ . '/show', ['post' => $post]);
    }

    public function form(ServerRequestInterface $request, CurrentRoute $route): ResponseInterface
    {
        $id = $route->getArgument('id');
        $post = $id === null ? ['id' => null, 'title' => '', 'content' => ''] : $this->posts->find((int) $id);
        if ($post === null) {
            return $this->responseFactory->createResponse(Status::NOT_FOUND);
        }

        $error = null;
        if ($request->getMethod() === 'POST') {
            $body = (array) $request->getParsedBody();
            $post['title'] = trim((string) ($body['title'] ?? ''));
            // The editor's markup is stored exactly as submitted: no trimming.
            $post['content'] = (string) ($body['content'] ?? '');

            if ($post['title'] === '') {
                $error = 'The title is required.';
            } else {
                $saved = $this->posts->save($id === null ? null : (int) $id, $post['title'], $post['content']);

                return $this->responseFactory->createResponse(Status::FOUND)
                    ->withHeader('Location', $this->urlGenerator->generate('post/show', ['id' => (string) $saved]));
            }
        }

        return $this->viewRenderer->render(__DIR__ . '/form', ['post' => $post, 'error' => $error]);
    }
}
