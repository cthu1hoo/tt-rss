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
        tree: Tree,
        item: FeedStoreItem;
    }): FeedTreeNode; // returns a _TreeNode

    getRowClass(item: FeedStoreItem, opened: boolean): string;
    getIconClass(item: FeedStoreItem, opened: boolean): string;

    // ---- Category CRUD ----
    editCategory(id: number, item: FeedStoreItem): void;
    removeCategory(id: number, item: FeedStoreItem): void;
    createCategory(): void;

    // ---- Feed CRUD ----
    editSelectedFeed(): void;
    editMultiple(): void;
    removeSelectedFeeds(): boolean;
    removeSelectedCategories(): void;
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

    model: FeedStoreCheckboxModel;
}

interface PrefFeedTreeConstructor {
    new (props?: Record<string, unknown>): PrefFeedTree;
}

// it's actually instantiated directly as lib.CheckBoxStoreModel so types should also need to be generated
// for that one at some point
// extending FeedStoreModel is technically wrong but it does operate on the same underlying data objects
declare interface FeedStoreCheckboxModel extends FeedStoreModel, CheckBoxStoreModel {
    getCheckedItems(): FeedStoreItem[];
}
