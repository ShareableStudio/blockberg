# Changelog

All packages share one version. What changes for users is listed here; versions follow
[Semantic Versioning](https://semver.org).

## Unreleased

The first version.

- The block editor for a `<textarea>`: `Blockberg.init(textarea, options)`, loaded in the background or as one file
- `blockberg/core`: reads and renders saved blocks, with an optional sanitizer and blocks rendered by PHP
- `blockberg/laravel` for Laravel 13, `blockberg/symfony` for Symfony 8, `blockberg/yii3` for Yii3: a form field, uploads
  and rendering
- The image and gallery blocks can choose from Blockberg Media or from a library of your own
