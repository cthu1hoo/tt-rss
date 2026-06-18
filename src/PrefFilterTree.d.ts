// @ts-check

/**
 * Type definitions for the fox.PrefFilterTree Dijit widget.
 * This widget extends lib.CheckBoxTree and provides filter management UI.
 */

interface PrefFilterTree extends CheckBoxTree {
    // ---- Lifecycle ----
    postCreate(): void;

    // ---- Node / tree rendering ----
    /**
     * Create a new tree node for a filter item.
     */
    _createTreeNode(args: {
        tree: Tree,
        item: FilterStoreItem
    }): unknown; // returns a _TreeNode

    /**
     * Get the display label for a filter item.
     */
    getLabel(item: FilterStoreItem): string;

    /**
     * Get the CSS class for the icon of a tree node.
     */
    getIconClass(item: FilterStoreItem, opened: boolean): string;

    /**
     * Get the CSS class for a tree row.
     */
    getRowClass(item: FilterStoreItem, opened: boolean): string;

    // ---- Click handling ----
    /**
     * Called when a tree node is clicked.
     */
    onClick(item: FilterStoreItem): void;

    // ---- Selection helpers ----
    /**
     * Get the IDs of all checked (selected) filter items.
     */
    getSelectedFilters(): number[];

    // ---- Filter operations ----
    /**
     * Reload the filter tree from the server.
     */
    reload(): void;

    /**
     * Toggle the visibility of filter rules in the tree.
     */
    hideOrShowFilterRules(hide: boolean): void;

    /**
     * Toggle filter rules visibility (reads/writes localStorage).
     */
    toggleRules(): void;

    /**
     * Reset the filter order on the server.
     */
    resetFilterOrder(): void;

    /**
     * Join (combine) the selected filters into one.
     */
    joinSelectedFilters(): void;

    /**
     * Remove the selected filters.
     */
    removeSelectedFilters(): boolean;

    /**
     * Clone the selected filter(s).
     */
    cloneSelectedFilters(): boolean;

    model: FilterStoreCheckboxModel;
}

interface PrefFilterTreeConstructor {
    new (props?: Record<string, unknown>): PrefFilterTree;
}

declare interface FilterStoreCheckboxModel extends CheckBoxStoreModel {
    getCheckedItems(): FilterStoreItem[];

    store: ItemFileWriteStore;
}

// unwrapped primitive types
declare interface _FilterStoreItem {
    bare_id: number;
    id: string;
    checkbox: boolean;
    enabled: boolean;
    last_triggered: string;

    /** filter name */
    name: string;

    /** concatenated actions wrapped in <li>: <li>Modify score +5</li><li>Other action</li> */
    param: string;

    /** concatenated rules wrapped in <li>: <li>some_regex|other on Article Tags in Category A</li><li>...</li> */
    rules: string;
}

// wrapped into arrays like dojo does at runtime
declare type FilterStoreItem = DojoInternalRecord<_FilterStoreItem>;
