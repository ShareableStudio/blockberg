<?php

declare(strict_types=1);

namespace Blockberg\Laravel\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;

/**
 * The block editor as a form field: <x-blockberg::editor name="content" :value="$post->content" />.
 * Renders a textarea holding the serialized blocks and starts Blockberg.init() on it. Init options are the
 * component defaults, then config('blockberg.editor'), then :options (later wins).
 */
final class Editor extends Component
{
    public readonly string $value;

    public readonly string $id;

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(
        public readonly string $name,
        string|\Stringable $value = '',
        ?string $id = null,
        public readonly array $options = [],
    ) {
        $this->value = (string) $value;
        $this->id = $id ?? self::idFromName($name);
    }

    public function render(): View
    {
        return $this->view('blockberg::components.editor', ['initOptions' => $this->initOptions()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function initOptions(): array
    {
        $defaults = [
            'csrf' => ['header' => 'X-CSRF-TOKEN', 'token' => csrf_token()],
            'locale' => app()->getLocale(),
            'maxUploadSize' => config('blockberg.max_upload_size'),
            'allowedMimeTypes' => config('blockberg.allowed_mime_types'),
        ];
        if (Route::has('blockberg.media')) {
            $defaults = ['uploadUrl' => route('blockberg.media')] + $defaults;
        }

        return array_merge($defaults, (array) config('blockberg.editor', []), $this->options);
    }

    /**
     * "post[content]" becomes "blockberg-post-content-1a2b3c4d": a valid id, unique even when two fields
     * share a name, without per-request static state.
     */
    private static function idFromName(string $name): string
    {
        $slug = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-');

        return 'blockberg-' . ($slug === '' ? '' : $slug . '-') . bin2hex(random_bytes(4));
    }
}
