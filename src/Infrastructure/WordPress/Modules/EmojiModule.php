<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * Removes the emoji detection script and styles, which every browser in use no longer needs.
 *
 * Options: `front` (the site and the embeds, on by default) and `admin` (the administration and the classic editor,
 * off by default). Emojis in feeds and e-mails keep their images: `wp_staticize_emoji` prints nothing in the page.
 */
final class EmojiModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::Emoji;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        if ($settings->flag('front')) {
            // Since WordPress 7.0 the script is printed in the footer, but it is still scheduled from wp_head.
            $hooks->removeAction('wp_head', 'print_emoji_detection_script', 7);
            $hooks->removeAction('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
            $hooks->removeAction('wp_print_styles', 'print_emoji_styles');
            $hooks->removeAction('embed_head', 'print_emoji_detection_script');
            $hooks->removeAction('enqueue_embed_scripts', 'wp_enqueue_emoji_styles');
            $hooks->addFilter('emoji_svg_url', '__return_false');
        }

        if ($settings->flag('admin')) {
            $hooks->removeAction('admin_print_scripts', 'print_emoji_detection_script');
            $hooks->removeAction('admin_enqueue_scripts', 'wp_enqueue_emoji_styles');
            $hooks->removeAction('admin_print_styles', 'print_emoji_styles');
            $hooks->addFilter('tiny_mce_plugins', self::withoutEmojiPlugin(...));
        }
    }

    /**
     * The plugins of the classic editor, without its emoji plugin.
     */
    public static function withoutEmojiPlugin(mixed $plugins): mixed
    {
        if (! is_array($plugins)) {
            return $plugins;
        }

        return array_values(array_filter($plugins, static fn (mixed $plugin): bool => $plugin !== 'wpemoji'));
    }
}
