/**
 * Type definitions for tt-rss feed management API responses.
 */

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
