<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress;

use Pollora\Comb\Domain\Menu\MenuRegrouper;
use Pollora\Comb\Domain\Menu\Regrouping;

/**
 * Regroups the side menu of the administration, once, as WordPress is about to print it.
 *
 * It runs in the `parent_file` filter, at the top of `menu-header.php`: the access checks, the page hooks and the page
 * title have all been settled on the menu as plugins built it, and only the printing is left. The entry of the screen
 * being shown is then told to WordPress as the group that holds it, and the row for the screen as the current row.
 *
 * @internal
 */
final class AdminMenuRegrouping
{
    private ?Regrouping $regrouping = null;

    /** @var array<string, array<int|string, array<int|string, mixed>>> the submenus as plugins built them */
    private array $originalSubmenu = [];

    private ?string $current = null;

    private string $originalParent = '';

    /**
     * @param  \Closure(): array<string, list<string>>  $groups  group label => the slugs of the entries it gathers, worked
     *                                                           out when the menu is printed, once the post types exist
     * @param  \Closure(array<int|string, array<int|string, mixed>>): (array{members: list<string>, back: string}|null)|null  $immersion
     *                                                                                                                                    for an immersive section: given the menu, the slugs of its entries and the text of the way back, or null
     *                                                                                                                                    when there is nothing to show; the menu of a screen of that section is then the section alone
     */
    public function __construct(private readonly \Closure $groups, private readonly ?\Closure $immersion = null) {}

    /**
     * The `parent_file` filter: gathers the entries, and names the group of the current entry.
     */
    public function parentFile(mixed $parentFile): mixed
    {
        if ($this->regrouping instanceof Regrouping) {
            return $this->current === null ? $parentFile : $this->regrouping->groupOf[$this->current];
        }

        /** @var array<int|string, array<int|string, mixed>> $menu */
        $menu = is_array($GLOBALS['menu'] ?? null) ? $GLOBALS['menu'] : [];
        /** @var array<string, array<int|string, array<int|string, mixed>>> $submenu */
        $submenu = is_array($GLOBALS['submenu'] ?? null) ? $GLOBALS['submenu'] : [];

        $this->originalSubmenu = $submenu;
        $this->originalParent = is_string($parentFile) ? $parentFile : '';

        $section = $this->immersion instanceof \Closure ? ($this->immersion)($menu) : null;

        if ($section !== null && $this->currentMember($section['members']) !== null) {
            // Inside the section: the section alone. Its entries keep their own parents, so nothing else changes.
            $this->regrouping = MenuRegrouper::immerse($menu, $submenu, $section['members'], $section['back']);
            $GLOBALS['menu'] = $this->regrouping->menu;
            $GLOBALS['submenu'] = $this->regrouping->submenu;

            return $parentFile;
        }

        $this->regrouping = MenuRegrouper::regroup($menu, $submenu, ($this->groups)(), self::address(...));
        $GLOBALS['menu'] = $this->regrouping->menu;
        $GLOBALS['submenu'] = $this->regrouping->submenu;

        $slug = $this->currentMember(array_keys($this->regrouping->groupOf));

        if ($slug !== null) {
            $this->current = $slug;

            return $this->regrouping->groupOf[$slug];
        }

        return $parentFile;
    }

    /**
     * The `submenu_file` filter: names the row of the current screen in its group.
     */
    public function submenuFile(mixed $submenuFile): mixed
    {
        if (! $this->regrouping instanceof Regrouping || $this->current === null) {
            return $submenuFile;
        }

        $screen = is_string($submenuFile) ? $submenuFile : $this->currentScreen($this->current);

        return $this->regrouping->rowOf[$this->current."\n".$screen] ?? $submenuFile;
    }

    /**
     * Gives `$parent_file` back as it was, for what reads it after the menu (the screen's parent base, in particular).
     */
    public function restoreParentFile(): void
    {
        if ($this->current !== null) {
            $GLOBALS['parent_file'] = $this->originalParent;
        }
    }

    /**
     * The script that keeps a group open while one of its rows is the current one. The React screens of WooCommerce
     * mark their own row as current once loaded, and only on the top-level entry they know (the one with their id):
     * the group that holds the row was left closed. It runs at load and each time the classes of the menu change.
     */
    public static function keepOpenScript(): string
    {
        return '(function(){var m=document.getElementById("adminmenu");if(!m||!window.MutationObserver){return}var busy=false;'
            .'function fix(){if(busy){return}busy=true;'
            .'m.querySelectorAll("li.menu-top.comb-group").forEach(function(li){'
            .'var on=li.classList.contains("wp-has-current-submenu");var cur=li.querySelector(".wp-submenu li.current");'
            .'if(!cur||on){return}'
            .'var a=li.querySelector(":scope>a.menu-top");'
            .'[li,a].forEach(function(e){if(e){e.classList.remove("wp-not-current-submenu");e.classList.add("wp-has-current-submenu","wp-menu-open")}})});'
            .'busy=false}'
            .'new MutationObserver(fix).observe(m,{subtree:true,attributes:true,attributeFilter:["class"]});fix()})();';
    }

    /**
     * The address `_wp_menu_output()` prints for a screen under a parent.
     */
    public static function address(string $parent, string $slug): string
    {
        $parentFile = (string) strtok($parent, '?');
        $screenFile = (string) strtok($slug, '?');
        $hook = get_plugin_page_hook($slug, $parent);

        if (empty($hook) && ($slug === 'index.php' || ! file_exists(WP_PLUGIN_DIR.'/'.$screenFile) || file_exists(ABSPATH.'/wp-admin/'.$screenFile))) {
            return $slug;
        }

        $viaParent = (file_exists(WP_PLUGIN_DIR.'/'.$parentFile) && ! is_dir(WP_PLUGIN_DIR.'/'.$parent)) || file_exists($parentFile);

        return esc_url(add_query_arg(['page' => $slug], $viaParent ? $parent : 'admin.php'));
    }

    /**
     * The slug, among `$slugs`, of the entry the current screen belongs to.
     *
     * @param  list<int|string>  $slugs
     */
    private function currentMember(array $slugs): ?string
    {
        $self = $GLOBALS['self'] ?? null;

        foreach ($slugs as $slug) {
            if ($this->originalParent === $slug || (empty($GLOBALS['typenow']) && $self === $slug)) {
                return (string) $slug;
            }
        }

        return null;
    }

    /**
     * The screen of an entry that WordPress would have marked as current: the rule of `_wp_menu_output()`, for the
     * entry as it was before it was moved.
     */
    private function currentScreen(string $parent): string
    {
        $screens = array_values($this->originalSubmenu[$parent] ?? []);

        if ($screens === []) {
            return $parent;
        }

        $self = is_string($GLOBALS['self'] ?? null) ? $GLOBALS['self'] : '';
        $page = is_string($GLOBALS['plugin_page'] ?? null) ? $GLOBALS['plugin_page'] : null;
        $type = is_string($GLOBALS['typenow'] ?? null) ? $GLOBALS['typenow'] : '';
        $selfType = $type !== '' ? $self.'?post_type='.$type : 'nothing';
        $file = strtok($parent, '?');

        foreach ($screens as $screen) {
            $slug = is_string($screen[2] ?? null) ? $screen[2] : '';

            if ($page === null ? $self === $slug : ($page === $slug && ($parent === $selfType || $parent === $self || ! file_exists((string) $file)))) {
                return $slug;
            }
        }

        return is_string($screens[0][2] ?? null) ? $screens[0][2] : $parent;
    }
}
