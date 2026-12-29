<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Menu;

/**
 * The text a label of the menu shows in a locale.
 *
 * A label is the text written in the configuration; `labels` gives, for a label, the text to show in each locale
 * (`'Content' => ['fr_FR' => 'Contenus', 'en' => 'Content']`). A key is a full locale (`fr_FR`) or only a language
 * (`fr`); the full locale wins. A label with no text for the locale is shown as written.
 */
final class Labels
{
    /** The translations of the default label of the content entry. */
    public const DEFAULT_CONTENT = [
        'Content' => [
            'en' => 'Content',
            'fr' => 'Contenus',
            'es' => 'Contenido',
            'de' => 'Inhalte',
            'it' => 'Contenuti',
            'pt' => 'Conteúdo',
            'nl' => 'Inhoud',
        ],
    ];

    /** The translations of the default title of the notices panel. */
    public const DEFAULT_NOTIFICATIONS = [
        'Notifications' => [
            'en' => 'Notifications',
            'fr' => 'Notifications',
            'es' => 'Notificaciones',
            'de' => 'Benachrichtigungen',
            'it' => 'Notifiche',
            'pt' => 'Notificações',
            'nl' => 'Meldingen',
        ],
    ];

    /** The translations of the default text of an empty notifications drawer. */
    public const DEFAULT_EMPTY = [
        'No notifications' => [
            'en' => 'No notifications',
            'fr' => 'Aucune notification',
            'es' => 'Sin notificaciones',
            'de' => 'Keine Benachrichtigungen',
            'it' => 'Nessuna notifica',
            'pt' => 'Nenhuma notificação',
            'nl' => 'Geen meldingen',
        ],
    ];

    /** The translations of the default label of the shop entry. */
    public const DEFAULT_SHOP = [
        'Shop' => [
            'en' => 'Shop',
            'fr' => 'Boutique',
            'es' => 'Tienda',
            'de' => 'Shop',
            'it' => 'Negozio',
            'pt' => 'Loja',
            'nl' => 'Winkel',
        ],
    ];

    /** The translations of the link that leaves the shop for the dashboard. */
    public const DEFAULT_BACK = [
        'Back to the dashboard' => [
            'en' => 'Back to the dashboard',
            'fr' => 'Retour au tableau de bord',
            'es' => 'Volver al escritorio',
            'de' => 'Zurück zur Übersicht',
            'it' => 'Torna alla bacheca',
            'pt' => 'Voltar ao painel',
            'nl' => 'Terug naar het dashboard',
        ],
    ];

    /**
     * @param  array<string, array<string, string>>  $labels  label => text by locale
     */
    public static function resolve(string $label, array $labels, string $locale): string
    {
        $texts = array_merge(self::DEFAULT_CONTENT[$label] ?? [], self::DEFAULT_NOTIFICATIONS[$label] ?? [], self::DEFAULT_EMPTY[$label] ?? [], self::DEFAULT_SHOP[$label] ?? [], self::DEFAULT_BACK[$label] ?? [], $labels[$label] ?? []);

        if ($texts === []) {
            return $label;
        }

        $normalised = [];

        foreach ($texts as $key => $text) {
            $normalised[strtolower(str_replace('-', '_', $key))] = $text;
        }

        $locale = strtolower(str_replace('-', '_', $locale));
        $language = strtok($locale, '_');

        if (isset($normalised[$locale])) {
            return $normalised[$locale];
        }

        if ($language !== false && isset($normalised[$language])) {
            return $normalised[$language];
        }

        return $label;
    }
}
