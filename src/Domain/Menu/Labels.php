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
    public const array DEFAULT_CONTENT = [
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
    public const array DEFAULT_NOTIFICATIONS = [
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
    public const array DEFAULT_EMPTY = [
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
    public const array DEFAULT_SHOP = [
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

    /** The translations of the link that leaves the shop for the dashboard; short, the menu is narrow. */
    public const array DEFAULT_BACK = [
        'Dashboard' => [
            'en' => 'Dashboard',
            'fr' => 'Tableau de bord',
            'es' => 'Escritorio',
            'de' => 'Übersicht',
            'it' => 'Bacheca',
            'pt' => 'Painel',
            'nl' => 'Dashboard',
        ],
    ];

    /** The translations of the texts of the dashboard widgets. */
    public const array DEFAULT_DASHBOARD = [
        'Quick Actions' => [
            'en' => 'Quick Actions',
            'fr' => 'Actions rapides',
            'es' => 'Acciones rápidas',
            'de' => 'Schnellaktionen',
            'it' => 'Azioni rapide',
            'pt' => 'Ações rápidas',
            'nl' => 'Snelle acties',
        ],
        'New post' => [
            'en' => 'New post',
            'fr' => 'Nouvel article',
            'es' => 'Nueva entrada',
            'de' => 'Neuer Beitrag',
            'it' => 'Nuovo articolo',
            'pt' => 'Novo artigo',
            'nl' => 'Nieuw bericht',
        ],
        'New page' => [
            'en' => 'New page',
            'fr' => 'Nouvelle page',
            'es' => 'Nueva página',
            'de' => 'Neue Seite',
            'it' => 'Nuova pagina',
            'pt' => 'Nova página',
            'nl' => 'Nieuwe pagina',
        ],
        'Upload media' => [
            'en' => 'Upload media',
            'fr' => 'Téléverser un média',
            'es' => 'Subir un archivo',
            'de' => 'Medien hochladen',
            'it' => 'Carica media',
            'pt' => 'Enviar mídia',
            'nl' => 'Media uploaden',
        ],
        'Moderate comments' => [
            'en' => 'Moderate comments',
            'fr' => 'Modérer les commentaires',
            'es' => 'Moderar comentarios',
            'de' => 'Kommentare moderieren',
            'it' => 'Modera i commenti',
            'pt' => 'Moderar comentários',
            'nl' => 'Reacties modereren',
        ],
        'View site' => [
            'en' => 'View site',
            'fr' => 'Voir le site',
            'es' => 'Ver el sitio',
            'de' => 'Website ansehen',
            'it' => 'Visualizza il sito',
            'pt' => 'Ver o site',
            'nl' => 'Site bekijken',
        ],
        'Settings' => [
            'en' => 'Settings',
            'fr' => 'Réglages',
            'es' => 'Ajustes',
            'de' => 'Einstellungen',
            'it' => 'Impostazioni',
            'pt' => 'Configurações',
            'nl' => 'Instellingen',
        ],
        'Pending Updates' => [
            'en' => 'Pending Updates',
            'fr' => 'Mises à jour en attente',
            'es' => 'Actualizaciones pendientes',
            'de' => 'Ausstehende Updates',
            'it' => 'Aggiornamenti in sospeso',
            'pt' => 'Atualizações pendentes',
            'nl' => 'Updates in afwachting',
        ],
        'Everything is up to date' => [
            'en' => 'Everything is up to date',
            'fr' => 'Tout est à jour',
            'es' => 'Todo está al día',
            'de' => 'Alles ist aktuell',
            'it' => 'Tutto è aggiornato',
            'pt' => 'Tudo está atualizado',
            'nl' => 'Alles is up-to-date',
        ],
        'View all updates' => [
            'en' => 'View all updates',
            'fr' => 'Voir toutes les mises à jour',
            'es' => 'Ver todas las actualizaciones',
            'de' => 'Alle Updates ansehen',
            'it' => 'Vedi tutti gli aggiornamenti',
            'pt' => 'Ver todas as atualizações',
            'nl' => 'Alle updates bekijken',
        ],
        'Check for updates' => [
            'en' => 'Check for updates',
            'fr' => 'Vérifier les mises à jour',
            'es' => 'Buscar actualizaciones',
            'de' => 'Nach Updates suchen',
            'it' => 'Controlla gli aggiornamenti',
            'pt' => 'Verificar atualizações',
            'nl' => 'Controleren op updates',
        ],
        'Server Health' => [
            'en' => 'Server Health',
            'fr' => 'État du serveur',
            'es' => 'Estado del servidor',
            'de' => 'Serverzustand',
            'it' => 'Stato del server',
            'pt' => 'Estado do servidor',
            'nl' => 'Serverstatus',
        ],
        'Memory' => [
            'en' => 'Memory',
            'fr' => 'Mémoire',
            'es' => 'Memoria',
            'de' => 'Arbeitsspeicher',
            'it' => 'Memoria',
            'pt' => 'Memória',
            'nl' => 'Geheugen',
        ],
        'Disk space' => [
            'en' => 'Disk space',
            'fr' => 'Espace disque',
            'es' => 'Espacio en disco',
            'de' => 'Speicherplatz',
            'it' => 'Spazio su disco',
            'pt' => 'Espaço em disco',
            'nl' => 'Schijfruimte',
        ],
        'Published' => [
            'en' => 'Published',
            'fr' => 'Publiés',
            'es' => 'Publicados',
            'de' => 'Veröffentlicht',
            'it' => 'Pubblicati',
            'pt' => 'Publicados',
            'nl' => 'Gepubliceerd',
        ],
        'Drafts' => [
            'en' => 'Drafts',
            'fr' => 'Brouillons',
            'es' => 'Borradores',
            'de' => 'Entwürfe',
            'it' => 'Bozze',
            'pt' => 'Rascunhos',
            'nl' => 'Concepten',
        ],
        'Scheduled' => [
            'en' => 'Scheduled',
            'fr' => 'Planifiés',
            'es' => 'Programados',
            'de' => 'Geplant',
            'it' => 'Programmati',
            'pt' => 'Agendados',
            'nl' => 'Gepland',
        ],
    ];

    /**
     * The text of a dashboard widget in a locale: the translation the package knows, then the one of the configuration.
     *
     * @param  array<string, array<string, string>>  $labels  label => text by locale
     */
    public static function text(string $label, array $labels, string $locale): string
    {
        return self::pick(array_merge(self::DEFAULT_DASHBOARD[$label] ?? [], self::DEFAULT_CONTENT[$label] ?? [], $labels[$label] ?? []), $label, $locale);
    }

    /**
     * @param  array<string, array<string, string>>  $labels  label => text by locale
     */
    public static function resolve(string $label, array $labels, string $locale): string
    {
        $texts = array_merge(self::DEFAULT_CONTENT[$label] ?? [], self::DEFAULT_NOTIFICATIONS[$label] ?? [], self::DEFAULT_EMPTY[$label] ?? [], self::DEFAULT_SHOP[$label] ?? [], self::DEFAULT_BACK[$label] ?? [], $labels[$label] ?? []);

        return self::pick($texts, $label, $locale);
    }

    /**
     * @param  array<string, string>  $texts  locale => text
     */
    private static function pick(array $texts, string $label, string $locale): string
    {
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
