<?php

namespace App\View\Components;

use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * Renders a Lucide icon inline from resources/icons, so icons work inside
 * Blade and Alpine templates alike without a client-side icon script.
 */
class Icon extends Component
{
    /** @var array<string, string> */
    private static array $cache = [];

    public function __construct(
        public string $name,
        public string|float $stroke = 2,
    ) {}

    public function paths(): string
    {
        return self::$cache[$this->name] ??= $this->load();
    }

    private function load(): string
    {
        $file = resource_path("icons/{$this->name}.svg");

        if (! is_file($file)) {
            throw new InvalidArgumentException("Unknown icon [{$this->name}].");
        }

        preg_match('/<svg[^>]*>(.*)<\/svg>/s', file_get_contents($file), $match);

        return trim($match[1] ?? '');
    }

    public function render()
    {
        return <<<'BLADE'
            <svg {{ $attributes->merge(['class' => 'size-4 shrink-0']) }} xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths() !!}</svg>
            BLADE;
    }
}
