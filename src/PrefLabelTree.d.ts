// @ts-check

/**
 * Type definitions for the fox.PrefLabelTree Dijit widget.
 * This widget extends lib.CheckBoxTree and provides label/tag management UI.
 */

interface PrefLabelTree extends CheckBoxTree {
    // ---- Lifecycle ----
    postCreate(): void;

    // ---- Node / tree rendering ----
    /**
     * Create a new tree node for a label item.
     */
    _createTreeNode(args: {
        item: {
            id: string;
            name: string;
            type?: string;
            bg_color?: string;
            fg_color?: string;
            bare_id?: string;
        };
    }): unknown; // returns a _TreeNode

    /**
     * Get the CSS class for the icon of a tree node.
     */
    getIconClass(item: unknown, opened: boolean): string;

    // ---- Label CRUD ----
    /**
     * Set the name of a label by its ID.
     */
    setNameById(id: string, name: string): void;

    /**
     * Open the edit dialog for a label.
     */
    editLabel(id: string): void;

    // ---- Selection helpers ----
    /**
     * Get the IDs of all checked (selected) label items.
     */
    getSelectedLabels(): string[];

    // ---- Label operations ----
    /**
     * Reset selected labels to their default colors.
     */
    resetColors(): void;

    /**
     * Remove the selected labels.
     */
    removeSelected(): boolean;

    /**
     * Reload the label tree from the server.
     */
    reload(): void;
}

interface PrefLabelTreeConstructor {
    new (props?: Record<string, unknown>): PrefLabelTree;
}
