/**
 * Type definitions for tt-rss backend API core/shared types.
 *
 * Domain-specific response types are split across:
 *   - backend-feeds.d.ts  (feed management)
 *   - backend-filters.d.ts (filter management)
 *   - backend-headlines.d.ts (article display)
 */

// ---- Shared label type ----

interface Label {
    id: number;
    fg_color: string;
    bg_color: string;
    caption: string;
}

// ---- init-params ----

interface InitParams {
    /** Show next feed after catchup (0/1) */
    on_catchup_show_next_feed: number;
    /** Hide read feeds (0/1) */
    hide_read_feeds: number;
    /** Enable feed categories (0/1) */
    enable_feed_cats: number;
    /** Sort feeds by unread count (0/1) */
    feeds_sort_by_unread: number;
    /** Confirm feed catchup (0/1) */
    confirm_feed_catchup: number;
    /** Auto-catchup (0/1) */
    cdm_auto_catchup: number;
    /** Fresh article max age in hours */
    fresh_article_max_age: number;
    /** Hide read shows special (0/1) */
    hide_read_shows_special: number;
    /** Combined display mode (0/1) */
    combined_display_mode: number;
    /** Debug headline IDs (0/1) */
    debug_headline_ids: number;
    /** Enable grid in combined display (0/1) */
    cdm_enable_grid: number;
    /** URL for fetching icons */
    icons_url: string;
    /** Cookie lifetime in seconds */
    cookie_lifetime: number;
    /** Default view mode */
    default_view_mode: string;
    /** Default view article limit */
    default_view_limit: number;
    /** Default view order-by */
    default_view_order_by: string;
    /** Bandwidth limit (0 = unlimited) */
    bw_limit: number;
    /** Whether the user is using the default password */
    is_default_pw: boolean;
    /** Label base index */
    label_base_index: number;
    /** Current theme identifier */
    theme: string;
    /** Comma-separated list of enabled plugin names */
    plugins: string;
    /** PHP platform name */
    php_platform: string;
    /** PHP version string */
    php_version: string;
    /** Self URL prefix */
    self_url_prefix: string;
    /** Maximum feed ID */
    max_feed_id: number;
    /** Total number of feeds */
    num_feeds: number;
    /** Hotkey definitions: array of key arrays */
    hotkeys: string[][];
    /** Widescreen mode (0/1) */
    widescreen: number;
    /** Icon indicator as data URI (base64 GIF) */
    icon_indicator_white: string;
    /** Icon oval as data URI (SVG) */
    icon_oval: string;
    /** Icon three dots as data URI (SVG) */
    icon_three_dots: string;
    /** Icon blank as data URI (base64 GIF) */
    icon_blank: string;
    /** User's labels */
    labels: Label[];
    /** CSRF token */
    csrf_token: string;
    /** default search language */
    default_search_language: string;
    /** list of all languages from PG */
    all_languages: string[];
}

// ---- runtime-info ----

interface RuntimeInfo {
    /** Maximum feed ID */
    max_feed_id: number;
    /** Total number of feeds */
    num_feeds: number;
    /** Whether combined display is expanded */
    cdm_expanded: boolean;
    /** User's labels */
    labels: Label[];
    /** Number of recent log events */
    recent_log_events: number;
}

// ---- these are added at runtime for theme switch ----

interface DarkLightThemeParams {
    // filled from global __default_dark_theme at startup
    default_dark_theme: string;

    // filled from global __default_light_theme at startup
    default_light_theme: string;

    // fetch()-ed based on above
    dark_theme_css: string;
    light_theme_css: string;
}

// ---- translations ----

interface TranslationEntry {
    // Structure depends on translation payload; kept open for now.
    // @todo
    [key: string]: unknown;
}

// ---- Sanity Check Response (init flow) ----

/** Top-level response from init-params endpoint */
interface SanityCheckResponse {
    /** Initialization parameters */
    'init-params': InitParams;
    /** Runtime state information */
    'runtime-info': RuntimeInfo;
    /** Translation data */
    translations: TranslationEntry[];
}

// ---- RPC Error ----

interface RpcError {
    /** Error code (e.g. "E_SUCCESS", "E_UNAUTHORIZED", "E_SCHEMA_MISMATCH") */
    code: string;
    /** Error-specific parameters */
    params: Record<string, unknown>;
}

// ---- Counter Entry ----

interface CounterEntry {
    /** Feed or category ID or special reserved value */
    id: number | 'global-unread' | 'subscribed-feeds';
    /** "feed" or "cat" */
    kind: string;
    /** Unread count */
    counter: number;
    /** Error message (if any) */
    error?: string;
    /** Timestamp string */
    ts?: string;
    /** Updated timestamp string */
    updated?: string;

    /** These are only returned for specific feeds, Feeds::get_virt() */

    /* displayed for some feeds when there are no unread articles */
    auxcounter?: number;

    /* how many starred/marked articles are there */
    markedcounter?: number;

    /* how many published articles are there */
    publishedcounter?: number;
}

// ---- RPC Response (parsed JSON from backend.php) ----

interface RpcResponse {
    /** Error object (present on error responses) */
    error?: RpcError;
    /** Sequence number for request matching */
    seq?: number;
    /** Message type (e.g. "UPDATE_COUNTERS") */
    message?: string;
    /** Array of counter entries */
    counters?: CounterEntry[];
    /** Runtime state information */
    'runtime-info'?: RuntimeInfo;
    /** Array of feed IDs (for UPDATE_COUNTERS) */
    feeds?: number[];
}
