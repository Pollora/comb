<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Menu;

/**
 * The side menu once its entries are gathered into groups.
 */
final readonly class Regrouping
{
    /**
     * @param  array<int|string, array<int|string, mixed>>  $menu  the top-level entries, groups in place of their members
     * @param  array<string, array<int|string, array<int|string, mixed>>>  $submenu  the submenus, with one more for each group
     * @param  array<string, string>  $groupOf  the slug of a gathered entry => the slug of its group
     * @param  array<string, string>  $rowOf  `<entry slug>\n<screen slug>` of a screen of a gathered entry => the slug of its row in the group
     */
    public function __construct(
        public array $menu,
        public array $submenu,
        public array $groupOf,
        public array $rowOf,
    ) {}
}
