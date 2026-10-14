/**
 * Type definitions for tt-rss headline/article display API responses.
 */

// ---- Toolbar (article view, not dijit.Toolbar) ----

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
    /** Label tuples: [id, caption, fg_color, bg_color] */
    labels: (string | number | null)[][];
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
