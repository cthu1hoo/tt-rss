// @ts-check

/**
 * Type definitions for the fox.PrefFeedTree Dijit widget.
 * This widget extends lib.CheckBoxTree and provides feed/category management UI.
 */

interface PrefFeedTree extends Tree {
    // ---- Cookie / persistence ----
    cookieName: string;
    persist: boolean;
    _openedNodes: Record<string, boolean>;

    // ---- Lifecycle ----
    postCreate(): void;
    _initState(): void;

    // ---- Node / tree rendering ----
    _createTreeNode(args: {
        item: Record<string, unknown>;
    }): unknown; // returns a _TreeNode

    getRowClass(item: unknown, opened: boolean): string;
    getIconClass(item: unknown, opened: boolean): string;

    // ---- Drag & drop ----
    onDndDrop(): void;
    checkItemAcceptance(
        target: Node,
        source: unknown,
        position: string
    ): boolean;

    // ---- Category CRUD ----
    editCategory(id: number, item: Record<string, unknown>|MenuItem): void;
    removeCategory(id: number, item: Record<string, unknown>|MenuItem): void;
    createCategory(): void;

    // ---- Feed CRUD ----
    editSelectedFeed(): void;
    editMultiple(): void;
    removeSelectedFeeds(): boolean;
    resetFeedOrder(): void;
    resetCatOrder(): void;

    // ---- Selection helpers ----
    getSelectedFeeds(): number[];
    getSelectedCategories(): number[];

    // ---- Bulk operations ----
    batchSubscribe(): void;
    showInactiveFeeds(): void;

    // ---- Status checks ----
    checkErrorFeeds(): void;
    checkInactiveFeeds(): void;

    // ---- State persistence ----
    _saveExpandedNodes(): void;
}

interface PrefFeedTreeConstructor {
    new (props?: Record<string, unknown>): PrefFeedTree;
}
