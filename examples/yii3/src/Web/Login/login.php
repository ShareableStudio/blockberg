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

use Yiisoft\Html\Html;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\View\WebView;

/**
 * @var WebView $this
 * @var UrlGeneratorInterface $urlGenerator
 * @var string $csrf
 * @var string $email
 * @var string|null $error
 */

$this->setTitle('Log in');
?>
<h1>Log in</h1>
<p>Demo user of this local example: <code>demo@example.test</code> / <code>demo</code></p>
<form method="post" action="<?= Html::encode($urlGenerator->generate('login')) ?>">
    <input type="hidden" name="_csrf" value="<?= Html::encode($csrf) ?>">
    <?php if ($error !== null): ?><p class="error"><?= Html::encode($error) ?></p><?php endif ?>
    <label for="email">Email</label>
    <input type="email" name="email" id="email" value="<?= Html::encode($email) ?>" required autofocus>
    <label for="password">Password</label>
    <input type="password" name="password" id="password" required>
    <button type="submit" class="button">Log in</button>
</form>
