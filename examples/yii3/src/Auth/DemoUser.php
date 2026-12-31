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

use Yiisoft\Auth\IdentityInterface;

/**
 * The demo user of this local example. Test credentials only (demo@example.test / demo), never use them anywhere
 * else.
 */
final class DemoUser implements IdentityInterface
{
    public const EMAIL = 'demo@example.test';

    // password_hash('demo', PASSWORD_DEFAULT)
    public const PASSWORD_HASH = '$2y$12$ofGGTaxpTB481Sr/lHNV2Oi5NZFLswaaHp3MDq1q.EB7No1FLef0S';

    public function getId(): ?string
    {
        return self::EMAIL;
    }
}
