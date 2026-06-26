/**
 * Type definitions for fox.SingleUseDialog and its specific dialog variants
 * used across the codebase (CommonDialogs.js, PrefFeedTree.js, Feeds.js,
 * App.js, CommonFilters.js, Article.js, PrefHelpers.js, PrefUsers.js,
 * PrefLabelTree.js).
 */

// ---- Base single-use dialog ----

/** Base properties available on all SingleUseDialog instances.
 * Methods below are injected at runtime by the fox.SingleUseDialog constructor.
 * They are optional in config objects but always present on the returned instance.
 */
interface SingleUseDialogBase {
    /** Dialog identifier */
    id?: string;
    /** Dialog title */
    title?: string;
    /** Dialog content (HTML string) */
    content: string;
    /** Show the dialog (injected at runtime) */
    show(): void;
    /** Hide the dialog (injected at runtime) */
    hide(): void;
    /** Validate form fields (injected at runtime) */
    validate(): boolean;
    /** Get/set dialog properties (injected at runtime) */
    attr<T = unknown>(name: string): T;
    attr<T = unknown>(name: string, value: T): T;
    /** Reference to the dialog's DOM node (injected at runtime) */
    domNode: Element;
    open: boolean;
    execute(): void;
}

// ====================================================================
// CommonDialogs.js dialogs
// ====================================================================

/** Subscribe to feed dialog */
interface SubscribeToFeedDialog extends SingleUseDialogBase {
    show_error(msg: string, additional_info?: string): void;
}

/** Feeds with update errors dialog */
interface ErrorFeedsDialog extends SingleUseDialogBase {
    getSelectedFeeds(): number[];
    removeSelected(): void;
    debugSelected(): void;
}

/** Edit feed dialog */
interface EditFeedDialog extends SingleUseDialogBase {
    unsubscribe(): void;
    uploadIcon(input: HTMLInputElement): void;
    removeIcon(feed_id: number): boolean;

    feed_title: string;
    E_ICON_FILE_TOO_LARGE: 'E_ICON_FILE_TOO_LARGE';
    E_ICON_RENAME_FAILED: 'E_ICON_RENAME_FAILED';
    E_ICON_UPLOAD_FAILED: 'E_ICON_UPLOAD_FAILED';
    E_ICON_UPLOAD_SUCCESS: 'E_ICON_UPLOAD_SUCCESS';
}

/** Generated feed URL dialog */
interface GeneratedFeedDialog extends SingleUseDialogBase {
    /** Feed ID */
    feed: number;
    /** Whether it's a category */
    is_cat: boolean;
    /** Search query */
    search?: string;
    regenFeedKey(): boolean;
}

/** OPML import result dialog */
interface OpmlImportDialog extends SingleUseDialogBase {
    onCancel(): void;
}
