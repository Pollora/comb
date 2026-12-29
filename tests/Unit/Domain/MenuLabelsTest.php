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

it('translates the default title of the notices panel, which the configuration can override', function (): void {
    expect(Labels::resolve('Notifications', [], 'fr_FR'))->toBe('Notifications')
        ->and(Labels::resolve('Notifications', [], 'de_DE'))->toBe('Benachrichtigungen')
        ->and(Labels::resolve('Notifications', [], 'es_ES'))->toBe('Notificaciones')
        ->and(Labels::resolve('Notifications', [], 'it_IT'))->toBe('Notifiche')
        ->and(Labels::resolve('Notifications', [], 'pt_BR'))->toBe('Notificações')
        ->and(Labels::resolve('Notifications', [], 'nl_NL'))->toBe('Meldingen')
        ->and(Labels::resolve('Notifications', [], 'ja'))->toBe('Notifications')
        ->and(Labels::resolve('Notifications', ['Notifications' => ['de' => 'Hinweise']], 'de_DE'))->toBe('Hinweise');
});

it('translates the default text of an empty notifications drawer', function (): void {
    expect(Labels::resolve('No notifications', [], 'fr_FR'))->toBe('Aucune notification')
        ->and(Labels::resolve('No notifications', [], 'de_DE'))->toBe('Keine Benachrichtigungen')
        ->and(Labels::resolve('No notifications', ['No notifications' => ['fr' => 'Rien à signaler']], 'fr_FR'))->toBe('Rien à signaler')
        ->and(Labels::resolve('No notifications', [], 'ja'))->toBe('No notifications');
});

it('translates the shop label and the way back to the dashboard, and lets the configuration win', function (): void {
    expect(Labels::resolve('Shop', [], 'fr_FR'))->toBe('Boutique')
        ->and(Labels::resolve('Shop', [], 'de_DE'))->toBe('Shop')
        ->and(Labels::resolve('Shop', [], 'ja'))->toBe('Shop')
        ->and(Labels::resolve('Shop', ['Shop' => ['fr' => 'Magasin']], 'fr_FR'))->toBe('Magasin')
        ->and(Labels::resolve('Back to the dashboard', [], 'fr_FR'))->toBe('Retour au tableau de bord')
        ->and(Labels::resolve('Back to the dashboard', [], 'es_ES'))->toBe('Volver al escritorio');
});
