---
paths:
  - "**/*.php"
---

# PHP Coding Style

Mandatory for new and changed PHP. Never reformat code you are not otherwise changing.

## 1) Layout

**PSR-12**, enforced by `.php-cs-fixer.php` once it exists (`make cs-fix`), plus `.editorconfig` (4 spaces,
LF, final newline). The formatter decides the layout; don't fight it.

```php
<?php

declare(strict_types=1);

namespace Blockberg\Core\Renderer;

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Registry\BlockRegistry;

final class Renderer
{
    public function __construct(
        private readonly BlockRegistry $registry,
    ) {
    }

    /**
     * @param list<Block> $blocks
     */
    public function render(array $blocks): string
    {
        // …
    }
}
```

- Every file starts with `declare(strict_types=1);`
- Namespace root `Blockberg\`: `Blockberg\Core\…`, `Blockberg\Symfony\…`, `Blockberg\Yii3\…`, `Blockberg\Laravel\…`
- **Supported PHP: 8.4 – 8.6** (`"php": ">=8.4.1 <8.7"`), and **8.2 – 8.6 for `packages/core`**, tests included
  (`">=8.2 <8.7"`): no typed class constants, `json_validate()`, `new X()->y()` … there. Elsewhere, don't use syntax or functions
  newer than 8.4 (no pipe operator, `array_first()`, `clone()` with properties …). Docker runs 8.5,
  so it won't catch this; CI on 8.4, and on 8.2 for core, will
- `final` classes by default; `readonly` properties for value objects (`Block`, `MediaItem`); promoted
  constructor properties
- Depend on interfaces from `core` (`MediaStorageInterface`, `BlockTypeInterface`), never on an adapter class
- No service locator, no static state that differs per request (adapters may run in long-lived workers)
- Single quotes; trailing commas in multi-line argument lists and arrays; `#[\Override]` is 8.3+, so don't use it

## 2) Errors

- Throw specific exceptions from `core` (`Blockberg\Core\Exception\…`), never a bare `\Exception`
- The parser never throws on malformed block markup: like WordPress, unknown or broken comments become
  freeform/HTML content, so a bad save never makes content unreadable
- Never swallow an exception silently

## 3) Output and security

- The renderer escapes what it builds; saved block HTML from the editor is trusted only as much as the host
  app's own sanitisation decides — document, don't guess
- Never `echo` from library code; return strings
- Forbidden in committed code: `var_dump`, `print_r`, `dd`, `die`, `exit`, commented-out code, and `TODO` /
  `FIXME` without an issue reference (`// TODO #12: …`)

## 4) Size & comments

- Keep a file under 400 lines; split by concern when it grows
- Comment only a fact the code can't show — a non-obvious *why*, a WordPress format quirk, a workaround
- PHPDoc only for what native types can't say: `list<Block>`, array shapes, generics, `@internal`,
  `@throws` that is part of the contract. No `@param`/`@return` that repeats the signature
- Public API classes (`Blockberg`, the widgets/components, interfaces) get a short class docblock: they are
  what users read
