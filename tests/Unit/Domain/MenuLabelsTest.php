<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Menu\ContentEntries;
use Pollora\Comb\Domain\Menu\Labels;

it('shows the text of the locale, then of its language, then the label as written', function (): void {
    $labels = ['Shop' => ['fr' => 'Boutique', 'fr_CA' => 'Magasin', 'de-DE' => 'Laden']];

    expect(Labels::resolve('Shop', $labels, 'fr_CA'))->toBe('Magasin')
        ->and(Labels::resolve('Shop', $labels, 'fr_FR'))->toBe('Boutique')
        ->and(Labels::resolve('Shop', $labels, 'de_DE'))->toBe('Laden')
        ->and(Labels::resolve('Shop', $labels, 'ja'))->toBe('Shop')
        ->and(Labels::resolve('Other', $labels, 'fr_FR'))->toBe('Other');
});

it('translates the default label of the content entry, which the configuration can override', function (): void {
    expect(Labels::resolve('Content', [], 'fr_FR'))->toBe('Contenus')
        ->and(Labels::resolve('Content', [], 'en_GB'))->toBe('Content')
        ->and(Labels::resolve('Content', [], 'ja'))->toBe('Content')
        ->and(Labels::resolve('Content', ['Content' => ['fr_FR' => 'Contenu']], 'fr_FR'))->toBe('Contenu');
});

it('gathers the post types of the menu but the media and the excluded ones', function (): void {
    $types = ['post', 'page', 'product', 'project'];

    expect(ContentEntries::slugs($types, [], []))->toBe(['edit.php?post_type=page', 'edit.php', 'edit.php?post_type=product', 'edit.php?post_type=project'])
        ->and(ContentEntries::slugs([...$types, 'attachment'], [], ['product']))->toBe(['edit.php?post_type=page', 'edit.php', 'edit.php?post_type=project'])
        ->and(ContentEntries::slugs($types, ['page', 'attachment', 'post'], ['page']))->toBe(['edit.php?post_type=page', 'upload.php', 'edit.php']);
});
