# Changelog

All packages share one version. What changes for users is listed here; versions follow
[Semantic Versioning](https://semver.org).

## 1.0.0

The first version.

- The block editor for a `<textarea>`: `Blockberg.init(textarea, options)`, loaded in the background or as one file
- `blockberg/core`: reads and renders saved blocks, with an optional sanitizer and blocks rendered by PHP
- `blockberg/laravel` for Laravel 13, `blockberg/symfony` for Symfony 8, `blockberg/yii3` for Yii3: a form field, uploads
  and rendering
- Floes, the plugins of Blockberg: blocks of your own. `floes` in `Blockberg.init()`, `Blockberg\Core\Floe` in PHP, and a setting in
  each adapter ([docs](docs/floes.md))
- The image and gallery blocks can choose from Blockberg Media or from a library of your own
