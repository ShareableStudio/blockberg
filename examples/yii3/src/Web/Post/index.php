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
 * @var list<array{id: int|string, title: string}> $posts
 */

$this->setTitle('Posts');
?>
<h1>Posts</h1>
<?php foreach ($posts as $post): ?>
    <p>
        <a href="<?= Html::encode($urlGenerator->generate('post/show', ['id' => (string) $post['id']])) ?>"><?= Html::encode($post['title']) ?></a>
        (<a href="<?= Html::encode($urlGenerator->generate('post/edit', ['id' => (string) $post['id']])) ?>">edit</a>)
    </p>
<?php endforeach ?>
<?php if ($posts === []): ?>
    <p>No posts yet. <a href="<?= Html::encode($urlGenerator->generate('post/new')) ?>">Create one</a>.</p>
<?php endif ?>
