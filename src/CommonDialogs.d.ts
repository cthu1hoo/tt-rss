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

// ====================================================================
// PrefFeedTree.js dialogs
// ====================================================================

/** Edit multiple feeds dialog */
interface EditMultipleFeedsDialog extends SingleUseDialogBase {
    toggleField(checkbox: unknown): void;
}

/** Batch subscribe dialog */
interface BatchSubscribeDialog extends SingleUseDialogBase {
}

/** Feeds without recent updates dialog */
interface InactiveFeedsDialog extends SingleUseDialogBase {
    getSelectedFeeds(): string[];
    removeSelected(): void;
}

// ====================================================================
// Feeds.js dialogs
// ====================================================================

/** Default password warning — informational only */
interface DefaultPasswordDialog extends SingleUseDialogBase {
    // No custom methods
}

/** Search articles dialog */
interface SearchDialog extends SingleUseDialogBase {

}

/** Filter feeds dialog */
interface FilterDialog extends SingleUseDialogBase {

}

// ====================================================================
// App.js dialogs
// ====================================================================

/** Unhandled exception error dialog — informational only */
interface ErrorDialog extends SingleUseDialogBase {
    // No custom methods
}

/** Keyboard shortcuts help dialog — informational only */
interface HotkeyHelpDialog extends SingleUseDialogBase {
    // No custom methods
}

// ====================================================================
// CommonFilters.js dialogs
// ====================================================================

/** Filter edit dialog (main filter editor) */

type AllowedFilterActions = 4 | 6 | 7 | 9 | 10;

interface FilterEditDialog extends SingleUseDialogBase {
    ACTION_TAG: 4;
    ACTION_SCORE: 6;
    ACTION_LABEL: 7;
    ACTION_PLUGIN: 9;
    ACTION_REMOVE_TAG: 10;
    PARAM_ACTIONS: AllowedFilterActions[];
    filter_info: FilterInfo;

    test(): void;
    insertRule(parentNode: Node, replaceNode: Node | null): void;
    insertAction(parentNode: Node, replaceNode: Node | null): void;
    editRule(replaceNode: Node | null, ruleStr?: string): void;
    editAction(replaceNode: Node | null, actionStr?: string): void;
    selectRules(select: boolean): void;
    selectActions(select: boolean): void;
    onRuleClicked(elem: Element): void;
    onActionClicked(elem: Element): void;
    removeFilter(): void;
    addAction(): void;
    addRule(): void;
    deleteAction(): void;
    deleteRule(): void;
}

/** Filter test dialog (shows test results) */
interface FilterTestDialog extends SingleUseDialogBase {
    results: number;
    limit: number;
    max_offset: number;
    getTestResults(params: Record<'method'|'offset'|'limit', string|number>, offset: number): void;
}

/** Filter rule edit dialog */
interface FilterRuleEditDialog extends SingleUseDialogBase {

}

/** Filter action edit dialog */
interface FilterActionEditDialog extends SingleUseDialogBase {
    select_labels(name: string, value: string, labels: Label[], attributes?: Record<string, string>, id?: string): string;
    toggleParam(sender: unknown): void;

}

// ====================================================================
// Article.js dialogs
// ====================================================================

/** Edit article tags dialog */
interface EditTagsDialog extends SingleUseDialogBase {

}

// ====================================================================
// PrefHelpers.js dialogs
// ====================================================================

/** Profile edit / management dialog */
interface ProfileEditDialog extends SingleUseDialogBase {
    getSelectedProfiles(): string[];
    cloneSelected(): void;
    removeSelected(): void;
    addProfile(): void;
    refresh(): void;
}

/** Customize stylesheet dialog */
interface CustomizeCSSDialog extends SingleUseDialogBase {
    apply(): void;
}

/** OPML import result dialog */
interface OpmlImportDialog extends SingleUseDialogBase {
    onCancel(): void;
}

// ====================================================================
// PrefUsers.js dialogs
// ====================================================================

/** Edit user dialog */
interface UserEditDialog extends SingleUseDialogBase {

}

// ====================================================================
// PrefLabelTree.js dialogs
// ====================================================================

/** Edit label dialog */
interface LabelEditDialog extends SingleUseDialogBase {
    setLabelColor(id: string | number, fg: string, bg: string): void;
}
