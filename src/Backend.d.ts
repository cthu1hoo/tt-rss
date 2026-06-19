/**
 * Type definitions for tt-rss backend API responses.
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

// ---- Toolbar ----

interface Toolbar {
    /** Site URL */
    site_url: string;
    /** Toolbar title */
    title: string;
    /** Error message */
    error: string;
    /** Last updated timestamp string */
    last_updated: string;
    /** Plugin menu items (HTML) */
    plugin_menu_items: string;
    /** Plugin buttons (HTML) */
    plugin_buttons: string;
}

// ---- Enclosures ----

interface Enclosure {
    /** Enclosure ID */
    id: number;
    /** URL to the content */
    content_url: string;
    /** MIME type */
    content_type: string;
    /** Title */
    title: string;
    /** Duration (string) */
    duration: string;
    /** Associated post ID */
    post_id: number;
    /** Image height */
    height: number;
    /** Image width */
    width: number;
    /** Filename */
    filename: string;
    /** this is not returned by backend (yet?) but may be set by enclosure-processing frontend plugin (like af_img_phash) to force-collapse enclosure display */
    collapse?: boolean;
}

interface Enclosures {
    /** Formatted HTML for enclosures */
    formatted: string;
    /** Array of enclosure entries */
    entries: Enclosure[];
    /** Whether enclosures can be inlined */
    can_inline: boolean;
    /** Whether inline text-only mode is active */
    inline_text_only: boolean;
}

// ---- Headline ----

interface Headline {
    /** Article ID */
    id: number;
    /** Article title */
    title: string;
    /** Last updated display string */
    updated: string;
    /** Long-form updated timestamp */
    updated_long: string;
    /** Whether to always display enclosures */
    always_display_enclosures: boolean;
    /** Feed site URL */
    site_url: string;
    /** Internal note (nullable) */
    note: string | null;
    /** Number of comments */
    num_comments: number;
    /** Comments HTML */
    comments: string;
    /** Internal ID */
    int_id: number;
    /** Language code */
    lang: string;
    /** Whether to hide images */
    hide_images: boolean;
    /** Whether the article is unread */
    unread: boolean;
    /** Feed ID */
    feed_id: number;
    /** Whether the article is marked */
    marked: boolean;
    /** Whether the article is published */
    published: boolean;
    /** Article link URL */
    link: string;
    /** Last read timestamp */
    last_read: string;
    /** Feed title */
    feed_title: string;
    /** Article content HTML */
    content: string;
    /** Author */
    author: string;
    /** Score */
    score: number;
    /** Number of labels */
    num_labels: number;
    /** Content preview */
    content_preview: string;
    /** Array of label IDs */
    labels: number[];
    /** Left buttons HTML */
    buttons_left: string;
    /** Buttons HTML */
    buttons: string;
    /** Enclosure data */
    enclosures: Enclosures;
    /** Import timestamp string */
    imported: string;
    /** Feed background color */
    feed_bg_color: string;
    /** Tags */
    tags: string[];
    /** formatted excerpt for combined mode */
    cdm_excerpt?: string;
    /** Whether the article is selected (client-only, synced via DOM class) */
    selected: boolean;
    /** Whether the article is the active/expanded article (client-only, synced via DOM class) */
    active: boolean;
}

// ---- Headlines ----

interface Headlines {
    /** Whether this is a vfeed */
    is_vfeed: boolean;
    /** Search query parts: [query, language] */
    search_query: [string, string];
    /** Toolbar information */
    toolbar: Toolbar;
    /** Array of headline objects */
    content: Headline[] | string;
    /** Category/feed ID */
    id: number;
    /** Whether this is a category */
    is_cat: boolean;
}

// ---- Headlines Info ----

interface HeadlinesInfo {
    /** Number of headlines */
    count: number;
    /** Whether to disable caching */
    disable_cache: boolean;
}

// ---- Headlines Response ----

interface HeadlinesResponse {
    /** Headlines data */
    headlines: Headlines;
    /** Headlines info */
    'headlines-info': HeadlinesInfo;
    /** Runtime state information */
    'runtime-info': RuntimeInfo;
}

// ---- Top-level response ----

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

// ---- Pref_Filters::testFilterDo ----

/** A single article matched during filter testing */
interface TestFilterItem {
    /** Article title */
    title: string;
    /** Feed title */
    feed_title: string;
    /** Date string (truncated) */
    date: string;
    /** Highlighted content preview */
    content_preview: string;
    /** Human-readable matched rule descriptions */
    rules: string[];
}

/** Response from Pref_Filters::testFilterDo */
interface TestFilterResponse {
    /** Number of articles before filtering */
    pre_filtering_count: number;
    /** Articles that matched the filter rules */
    items: TestFilterItem[];
}

// ---- Pref_Filters API ----

/** Response from Pref_Filters::editrule */
interface EditRuleResponse {
    /** HTML for the feed/category multi-select dropdown */
    multiselect: string;
}

/** A single filter rule */
interface FilterRule {
    /** Regular expression pattern */
    reg_exp: string;
    /** Filter type code (1=Title, 2=Content, 3=Title or Content, 4=Link, 6=Author, 7=Article Tags, etc.) */
    filter_type: number;
    /** Array of feed/category IDs the rule applies to */
    feed_id: string[];
    /** Human-readable rule description (HTML) */
    name: string;
}

/** A single filter action */
interface FilterAction {
    /** Action type code (1=Delete, 2=Mark as read, 3=Set starred, 4=Assign tags, 5=Publish, 6=Modify score, 7=Assign label, 8=Do nothing, 9=Invoke plugin, 10=Ignore tags, etc.) */
    action_id: number;
    /** Action parameter value */
    action_param: string;
    /** Human-readable parameter label */
    action_param_label: string;
    /** Human-readable action description (HTML) */
    name: string;
}

/** Filter metadata returned by Pref_Filters::edit */
interface FilterInfo {
    /** Filter ID */
    id: number;
    /** Whether the filter is enabled */
    enabled: boolean;
    /** Whether to match any rule (vs. all rules) */
    match_any_rule: boolean;
    /** Whether to invert matching */
    inverse: boolean;
    /** Filter title */
    title: string;
    /** Array of filter rules */
    rules: FilterRule[];
    /** Array of filter actions */
    actions: FilterAction[];
    /** Filter type lookup: { [code]: label } */
    filter_types: Record<string, string>;
    /** Action type lookup: { [code]: label } */
    action_types: Record<string, string>;
    /** Plugin actions: { "className:action": "className: description" } */
    plugin_actions: Record<string, string>;
    /** Available labels for assign-label action */
    labels: Label[];
}

// ---- Pref_Users API ----

interface UserEditReply {
    /** User data object */
    user: {
        id: number;
        login: string;
        access_level: number;
        email: string;
        full_name: string;
        otp_enabled: boolean;
    };
    /** Access level name lookup */
    access_level_names: Record<number, string>;
}

interface UserDetailsReply {
    /** User login */
    login: string;
    /** Access level number */
    access_level: number;
    /** Registration timestamp */
    created: string;
    /** Last login timestamp */
    last_login: string;
    /** Number of stored articles */
    stored_articles: number;
}

// ---- Feeds::add() ----

/**
 * Response from Feeds::add()
 *
 * Code meanings:
 *  0 - Feed already exists
 *  1 - Feed added successfully
 *  2 - Invalid URL
 *  3 - URL content is HTML, no feeds available
 *  4 - URL content is HTML with multiple feeds (call extractfeedurls)
 *  5 - Couldn't download the URL content
 *  6 - Feed parsing failure (invalid content)
 *  7 - Error creating feed database entry
 *  8 - Permission denied (readonly access)
 */
interface AddFeedResult {
    /** Status code (0-8) */
    code: 0 | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8;
    /** Feed ID (present when code is 0 or 1) */
    feed_id?: number;
    /** Discovered feed URLs (present when code is 4) */
    feeds?: string[];
    /** Optional error/message string (present for codes 3, 5, 6) */
    message?: string;
}

interface AddFeedResponse {
    result: AddFeedResult;
}

// ---- Pref_Feeds::feedsWithErrors() ----

/** A feed entry returned by feedsWithErrors() */
interface FeedWithError {
    /** Feed ID */
    id: number;
    /** Feed title */
    title: string;
    /** Feed URL */
    feed_url: string;
    /** Last error message (non-empty) */
    last_error: string;
    /** Associated site URL */
    site_url: string;
}

/**
 * Response from Pref_Feeds::feedsWithErrors()
 * Plain array of feeds that have a non-empty last_error.
 */
type FeedsWithErrorsResponse = FeedWithError[];

// ---- Pref_Feeds::editfeed() ----

/**
 * Feed row returned by Pref_Feeds::editfeed().
 * Mirrors the ttrss_feeds table columns plus computed fields.
 */
interface FeedRow {
    /** Feed ID */
    id: number;
    /** Owner user ID */
    owner_uid: number;
    /** Feed title */
    title: string;
    /** Associated category ID (nullable) */
    cat_id: number | null;
    /** Feed URL */
    feed_url: string;
    /** Icon URL */
    icon_url: string;
    /** Update interval code (0 = default) */
    update_interval: number;
    /** Purge interval code (0 = default) */
    purge_interval: number;
    /** Last update timestamp (nullable) */
    last_updated: string | null;
    /** Last unconditional update timestamp (nullable) */
    last_unconditional: string | null;
    /** Last error message */
    last_error: string;
    /** Last modified metadata */
    last_modified: string;
    /** Favicon average color (nullable) */
    favicon_avg_color: string | null;
    /** Whether favicon is custom */
    favicon_is_custom: boolean | null;
    /** Feed site URL */
    site_url: string;
    /** Basic auth login (nullable) */
    auth_login: string;
    /** Parent feed ID (nullable, for virtual feeds) */
    parent_feed: number | null;
    /** Whether feed is private */
    private: boolean;
    /** Basic auth password (decrypted) */
    auth_pass: string;
    /** Whether feed is hidden */
    hidden: boolean;
    /** Whether to include in digest */
    include_in_digest: boolean;
    /** Whether content is RTL */
    rtl_content: boolean;
    /** Whether to cache images */
    cache_images: boolean;
    /** Whether to hide images */
    hide_images: boolean;
    /** Whether to cache content */
    cache_content: boolean;
    /** Last viewed timestamp (nullable) */
    last_viewed: string | null;
    /** Last update started timestamp (nullable) */
    last_update_started: string | null;
    /** Last successful update timestamp (nullable) */
    last_successful_update: string | null;
    /** Update method code */
    update_method: number;
    /** Whether to always display enclosures */
    always_display_enclosures: boolean;
    /** Feed order ID */
    order_id: number;
    /** Whether to mark unread on update */
    mark_unread_on_update: boolean;
    /** Whether to update on checksum change */
    update_on_checksum_change: boolean;
    /** Whether to strip images */
    strip_images: boolean;
    /** View settings string */
    view_settings: string;
    /** PubSub state code */
    pubsub_state: number;
    /** Last favicon check timestamp (nullable) */
    favicon_last_checked: string | null;
    /** Feed language code */
    feed_language: string;
    /** Whether auth_pass is encrypted */
    auth_pass_encrypted: boolean;
    /** Computed icon: false if no icon, otherwise icon URL string */
    icon: false | string;
}

/** Category dropdown settings from editfeed() */
interface EditFeedCats {
    /** Whether feed categories are enabled */
    enabled: boolean;
    /** HTML for the category select dropdown */
    select: string;
}

/** Language options from editfeed() */
interface EditFeedLang {
    /** Whether language selection is enabled */
    enabled: boolean;
    /** Default language */
    default: string;
    /** list of languages */
    all: string[];
}

/** Update/purge interval options from editfeed() */
interface EditFeedIntervals {
    /** Update intervals and labels i.e. 7 => 1 week old */
    update: Record<number, string>;
    /** Purge interval options */
    purge: Record<number, string>;
}

/**
 * Response from Pref_Feeds::editfeed()
 *
 * Success response (200):
 *   { feed, cats, plugin_data, force_purge, intervals, user, lang }
 *
 * Error response (404):
 *   { error: string }
 */

/** forbidden to login */
type ACCESS_LEVEL_DISABLED         = -2;

/** can't subscribe to new feeds, feeds are not updated */
type ACCESS_LEVEL_READONLY     = -1;

/** no restrictions, regular user */
type ACCESS_LEVEL_USER             = 0;

/** not used, same as regular user */
type ACCESS_LEVEL_POWERUSER        = 5;

/** has administrator permissions */
type ACCESS_LEVEL_ADMIN            = 10;

/** used by self::user_modify() to keep current access level */
type ACCESS_LEVEL_KEEP_CURRENT = -1024;

type ACCESS_LEVELS = ACCESS_LEVEL_DISABLED | ACCESS_LEVEL_READONLY | ACCESS_LEVEL_USER | ACCESS_LEVEL_POWERUSER | ACCESS_LEVEL_ADMIN | ACCESS_LEVEL_KEEP_CURRENT;

interface EditFeedResponse {
    /** Feed data with computed icon field */
    feed: FeedRow;
    /** Category dropdown settings */
    cats: EditFeedCats;
    /** Plugin hook output (HTML) */
    plugin_data: string;
    /** Force purge interval (0 = disabled) */
    force_purge: number;
    /** Update and purge interval options */
    intervals: EditFeedIntervals;
    /** User permissions */
    user: {
        /** User access level */
        access_level: ACCESS_LEVELS;
    };
    /** Language selection options */
    lang: EditFeedLang;
    /** Error message (present on 404) */
    error?: string;
}

// ---- Pref_Prefs Plugins API ----

interface PluginInfo {
    /** Plugin name (machine-readable) */
    name: string;
    /** Whether the plugin is installed locally */
    is_local: boolean;
    /** Whether the plugin is system-enabled (globally) */
    system_enabled: boolean;
    /** Whether the plugin is user-enabled */
    user_enabled: boolean;
    /** Whether the plugin stores data */
    has_data: boolean;
    /** Whether the plugin is a core system plugin */
    is_system: boolean;
    /** Plugin version string */
    version: string;
    /** Plugin author */
    author: string;
    /** Plugin description */
    description: string;
    /** URL for more information */
    more_info: string;
}

interface PluginsListReply {
    /** Array of available plugins */
    plugins: PluginInfo[];
    /** Whether the current user is an admin */
    is_admin: boolean;
}
