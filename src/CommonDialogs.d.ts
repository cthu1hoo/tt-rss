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
}

// ====================================================================
// CommonDialogs.js dialogs
// ====================================================================

/** Safe mode warning — informational only */
interface SafeModeWarningDialog extends SingleUseDialogBase {
    // No custom methods
}

/** Subscribe to feed dialog */
interface SubscribeToFeedDialog extends SingleUseDialogBase {
    show_error(msg: string, additional_info?: string): void;
    execute(): void;
}

/** Feeds with update errors dialog */
interface ErrorFeedsDialog extends SingleUseDialogBase {
    getSelectedFeeds(): string[];
    removeSelected(): void;
    debugSelected(): void;
}

/** Edit feed dialog */
interface EditFeedDialog extends SingleUseDialogBase {
    unsubscribe(): void;
    uploadIcon(input: HTMLInputElement): void;
    removeIcon(feed_id: number): boolean;
    execute(): boolean;

    feed_title: string;
    E_ICON_FILE_TOO_LARGE: string;
    E_ICON_RENAME_FAILED: string;
    E_ICON_UPLOAD_FAILED: string;
    E_ICON_UPLOAD_SUCCESS: string;
}

/** Generated feed URL dialog */
interface GeneratedFeedDialog extends SingleUseDialogBase {
    regenFeedKey(feed: string | number, is_cat: string | boolean): boolean;
}

// ====================================================================
// PrefFeedTree.js dialogs
// ====================================================================

/** Edit multiple feeds dialog */
interface EditMultipleFeedsDialog extends SingleUseDialogBase {
    toggleField(checkbox: unknown): void;
    execute(): void;
}

/** Batch subscribe dialog */
interface BatchSubscribeDialog extends SingleUseDialogBase {
    execute(): void;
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
    execute(): void;
}

/** Filter feeds dialog */
interface FilterDialog extends SingleUseDialogBase {
    execute(): void;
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
interface FilterEditDialog extends SingleUseDialogBase {
    ACTION_TAG: number;
    ACTION_SCORE: number;
    ACTION_LABEL: number;
    ACTION_PLUGIN: number;
    ACTION_REMOVE_TAG: number;
    PARAM_ACTIONS: number[];
    filter_info: Record<string, unknown>;

    test(): void;
    insertRule(parentNode: Node, replaceNode: Node | null): void;
    insertAction(parentNode: Node, replaceNode: Node | null): void;
    editRule(replaceNode: Node | null, ruleStr?: string): void;
    editAction(replaceNode: Node | null, actionStr?: string): void;
    selectRules(select: string): void;
    selectActions(select: string): void;
    onRuleClicked(elem: EventTarget): void;
    onActionClicked(elem: EventTarget): void;
    removeFilter(): void;
    addAction(): void;
    addRule(): void;
    deleteAction(): void;
    deleteRule(): void;
    execute(): void;
}

/** Filter test dialog (shows test results) */
interface FilterTestDialog extends SingleUseDialogBase {
    results: number;
    limit: number;
    max_offset: number;
    getTestResults(params: Record<string, unknown>, offset: number): void;
}

/** Filter rule edit dialog */
interface FilterRuleEditDialog extends SingleUseDialogBase {
    execute(): void;
}

/** Filter action edit dialog */
interface FilterActionEditDialog extends SingleUseDialogBase {
    select_labels(name: string, value: string, labels: Record<string, {caption: string}>, attributes?: Record<string, string>, id?: string): string;
    toggleParam(sender: unknown): void;
    execute(): void;
}

// ====================================================================
// Article.js dialogs
// ====================================================================

/** Edit article tags dialog */
interface EditTagsDialog extends SingleUseDialogBase {
    execute(): void;
}

// ====================================================================
// PrefHelpers.js dialogs
// ====================================================================

/** Digest preview dialog — informational only */
interface DigestPreviewDialog extends SingleUseDialogBase {
    // No custom methods
}

/** Profile edit / management dialog */
interface ProfileEditDialog extends SingleUseDialogBase {
    getSelectedProfiles(): string[];
    cloneSelected(): void;
    removeSelected(): void;
    addProfile(): void;
    refresh(): void;
    execute(): void;
}

/** Customize stylesheet dialog */
interface CustomizeCSSDialog extends SingleUseDialogBase {
    apply(): void;
    execute(): void;
}

/** OPML import result dialog */
interface OpmlImportDialog extends SingleUseDialogBase {
    onCancel(): void;
    execute(): void;
}

// ====================================================================
// PrefUsers.js dialogs
// ====================================================================

/** Edit user dialog */
interface UserEditDialog extends SingleUseDialogBase {
    execute(): void;
}

// ====================================================================
// PrefLabelTree.js dialogs
// ====================================================================

/** Edit label dialog */
interface LabelEditDialog extends SingleUseDialogBase {
    setLabelColor(id: string | number, fg: string, bg: string): void;
    execute(): void;
}
