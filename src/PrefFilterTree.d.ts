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
        item: {
            id: string;
            name: string;
            enabled?: boolean;
            param?: string[];
            rules?: string;
            feed?: string;
            inverse?: boolean;
            last_triggered?: string;
            bare_id?: string;
            bare_name?: string;
        };
    }): unknown; // returns a _TreeNode

    /**
     * Get the display label for a filter item.
     */
    getLabel(item: {
        name: string;
        feed?: string;
        inverse?: boolean;
        last_triggered?: string;
    }): string;

    /**
     * Get the CSS class for the icon of a tree node.
     */
    getIconClass(item: unknown, opened: boolean): string;

    /**
     * Get the CSS class for a tree row.
     */
    getRowClass(item: unknown, opened: boolean): string;

    // ---- Drag & drop ----
    /**
     * Check whether a drag-and-drop position is accepted.
     */
    checkItemAcceptance(
        target: Node,
        source: unknown,
        position: string
    ): boolean;

    /**
     * Called after a drag-and-drop operation completes.
     */
    onDndDrop(): void;

    // ---- Click handling ----
    /**
     * Called when a tree node is clicked.
     */
    onClick(item: { id: string }): void;

    // ---- Selection helpers ----
    /**
     * Get the IDs of all checked (selected) filter items.
     */
    getSelectedFilters(): string[];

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
}

interface PrefFilterTreeConstructor {
    new (props?: Record<string, unknown>): PrefFilterTree;
}
