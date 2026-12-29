<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Menu;

/**
 * What a slug of the configuration points at: a top-level entry (`'tools.php'`), or a screen under one, written
 * `'parent-slug>child-slug'` (`'options-general.php>options-discussion.php'`).
 */
final readonly class MenuTarget
{
    private function __construct(
        public string $parent,
        public ?string $child,
    ) {}

    public static function parse(string $slug): self
    {
        $parts = explode('>', $slug, 2);

        return isset($parts[1]) && $parts[1] !== '' && $parts[0] !== '' ? new self($parts[0], $parts[1]) : new self(rtrim($parts[0], '>'), null);
    }
}
