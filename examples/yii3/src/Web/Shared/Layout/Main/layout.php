<?php

declare(strict_types=1);

use Yiisoft\Html\Html;

/**
 * @var \App\Shared\ApplicationParams $applicationParams
 * @var Yiisoft\Assets\AssetManager $assetManager
 * @var string $content
 * @var string|null $csrf
 * @var Yiisoft\View\WebView $this
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 */

// Registered bundles, including the ones Blockberg's widgets registered while rendering $content.
$this->addCssFiles($assetManager->getCssFiles());
$this->addCssStrings($assetManager->getCssStrings());
$this->addJsFiles($assetManager->getJsFiles());
$this->addJsStrings($assetManager->getJsStrings());
$this->addJsVars($assetManager->getJsVars());

$this->beginPage()
?>
<!DOCTYPE html>
<html lang="<?= Html::encode($applicationParams->locale) ?>">
<head>
    <meta charset="<?= Html::encode($applicationParams->charset) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->getTitle()) ?></title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; color: #1e1e1e; background: #f6f7f7; }
        nav { display: flex; gap: 1rem; align-items: center; padding: .75rem 1.5rem; background: #1e1e1e; }
        nav a, nav button { color: #fff; background: none; border: 0; font: inherit; cursor: pointer; text-decoration: none; }
        nav form { margin-left: auto; }
        main { max-width: 960px; margin: 1.5rem auto; padding: 0 1rem; }
        label { display: block; font-weight: 600; margin: 1rem 0 .25rem; }
        input[type=text], input[type=email], input[type=password] { width: 100%; box-sizing: border-box; padding: .5rem; }
        .button { display: inline-block; margin-top: 1rem; padding: .5rem 1rem; color: #fff; background: #3858e9; border: 0; border-radius: 2px; font: inherit; cursor: pointer; text-decoration: none; }
        .error { color: #b32d2e; }
        .post { background: #fff; padding: 1rem 1.5rem; }
    </style>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>
<nav>
    <a href="<?= Html::encode($urlGenerator->generate('post/index')) ?>">Posts</a>
    <a href="<?= Html::encode($urlGenerator->generate('post/new')) ?>">New post</a>
    <form method="post" action="<?= Html::encode($urlGenerator->generate('logout')) ?>">
        <input type="hidden" name="_csrf" value="<?= Html::encode((string) $csrf) ?>">
        <button type="submit">Log out</button>
    </form>
</nav>
<main>
    <?= $content ?>
</main>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
