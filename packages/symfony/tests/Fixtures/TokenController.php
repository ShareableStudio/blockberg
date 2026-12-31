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

namespace Blockberg\Symfony\Tests\Fixtures;

use Blockberg\Symfony\Form\BlockbergType;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Hands a browser test the upload CSRF token of its own session.
 */
final class TokenController
{
    public function __construct(private readonly CsrfTokenManagerInterface $tokens)
    {
    }

    public function __invoke(): Response
    {
        return new Response($this->tokens->getToken(BlockbergType::CSRF_TOKEN_ID)->getValue());
    }
}
