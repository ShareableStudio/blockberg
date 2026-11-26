<?php

declare(strict_types=1);

namespace Blockberg\Yii3\Widget;

use Blockberg\Yii3\Asset\BlockbergContentAsset;
use Blockberg\Yii3\ContentRenderer;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Widget\Widget;

/**
 * Saved block content rendered for a page: `<?= BlockbergContent::widget()->content($post->content) ?>`.
 *
 * Outputs core's rendering inside `<div class="blockberg-content">` (cleaned by the configured sanitizer, if
 * any) and registers frontend.css with the AssetManager. Empty content renders as an empty string.
 */
final class BlockbergContent extends Widget
{
    private ?string $content = null;

    public function __construct(
        private readonly ContentRenderer $renderer,
        private readonly AssetManager $assetManager,
    ) {
    }

    public function content(string|\Stringable|null $markup): self
    {
        $new = clone $this;
        $new->content = $markup === null ? null : (string) $markup;

        return $new;
    }

    public function render(): string
    {
        $html = $this->renderer->render($this->content);
        if ($html !== '') {
            $this->assetManager->register(BlockbergContentAsset::class);
        }

        return $html;
    }
}
