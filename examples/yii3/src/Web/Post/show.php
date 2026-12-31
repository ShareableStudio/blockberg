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

use Blockberg\Yii3\Widget\BlockbergContent;
use Yiisoft\Html\Html;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\View\WebView;

/**
 * @var WebView $this
 * @var UrlGeneratorInterface $urlGenerator
 * @var array{id: int|string, title: string, content: string} $post
 */

$this->setTitle($post['title']);
?>
<div class="post">
    <h1><?= Html::encode($post['title']) ?></h1>
    <?= BlockbergContent::widget()->content($post['content']) ?>
</div>
<p><a href="<?= Html::encode($urlGenerator->generate('post/edit', ['id' => (string) $post['id']])) ?>">Edit</a></p>
