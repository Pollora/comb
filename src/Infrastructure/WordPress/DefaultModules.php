<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Infrastructure\WordPress\Modules\AdminModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\CommentsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\DashboardModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\EmbedsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\EmojiModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\FeedsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\HeadLinksModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\ListsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\MenuModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\NiceSearchModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\NoticesModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\PingsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\PolishModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\RandomContentModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\SchemeModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\ScreenModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\SelfPingsModule;

/**
 * Every module the package implements, in the order they register.
 *
 * @internal
 */
final class DefaultModules
{
    /**
     * @return list<Module>
     */
    public static function all(): array
    {
        return [
            new RandomContentModule,
            new HeadLinksModule,
            new EmojiModule,
            new SelfPingsModule,
            new FeedsModule,
            new EmbedsModule,
            new PingsModule,
            new CommentsModule,
            new NiceSearchModule,
            new AdminModule,
            new MenuModule,
            new NoticesModule,
            new ListsModule,
            new ScreenModule,
            new DashboardModule,
            new PolishModule,
            new SchemeModule,
        ];
    }
}
