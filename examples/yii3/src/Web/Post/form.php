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

use Blockberg\Yii3\Widget\BlockbergInput;
use Yiisoft\Html\Html;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\View\WebView;

/**
 * @var WebView $this
 * @var UrlGeneratorInterface $urlGenerator
 * @var string $csrf
 * @var array{id: int|string|null, title: string, content: string} $post
 * @var string|null $error
 */

$title = $post['id'] === null ? 'New post' : 'Edit post';
$this->setTitle($title);
$action = $post['id'] === null
    ? $urlGenerator->generate('post/new')
    : $urlGenerator->generate('post/edit', ['id' => (string) $post['id']]);
?>
<h1><?= Html::encode($title) ?></h1>
<form method="post" action="<?= Html::encode($action) ?>">
    <input type="hidden" name="_csrf" value="<?= Html::encode($csrf) ?>">
    <label for="title">Title</label>
    <input type="text" name="title" id="title" value="<?= Html::encode($post['title']) ?>" required>
    <?php if ($error !== null): ?><p class="error"><?= Html::encode($error) ?></p><?php endif ?>
    <label for="content">Content</label>
    <?= BlockbergInput::widget()->name('content')->id('content')->value($post['content']) ?>
    <button type="submit" class="button">Save</button>
</form>
