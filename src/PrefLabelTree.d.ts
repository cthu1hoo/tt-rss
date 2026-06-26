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
        tree: Tree,
        item: LabelStoreItem;
    }): unknown; // returns a _TreeNode

    /**
     * Get the CSS class for the icon of a tree node.
     */
    getIconClass(item: LabelStoreItem, opened: boolean): string;

    // ---- Label CRUD ----
    /**
     * Set the name of a label by its ID.
     */
    setNameById(id: number, name: string): void;

    /**
     * Open the edit dialog for a label.
     */
    editLabel(id: number): void;

    // ---- Selection helpers ----
    /**
     * Get the IDs of all checked (selected) label items.
     */
    getSelectedLabels(): number[];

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

    model: LabelStoreCheckboxModel;
}

interface PrefLabelTreeConstructor {
    new (props?: Record<string, unknown>): PrefLabelTree;
}

declare interface LabelStoreCheckboxModel extends CheckBoxStoreModel {
    getCheckedItems(): LabelStoreItem[];

    store: ItemFileWriteStore;
}

declare interface _LabelStoreItem {
    bare_id: number;
    id: string;
    checkbox: boolean;
    fg_color: string;
    bg_color: string;
    name: string;
    type: 'label';
}

// wrapped into arrays like dojo does at runtime
declare type LabelStoreItem = DojoInternalRecord<_LabelStoreItem>;

// ====================================================================
// PrefLabelTree.js dialogs
// ====================================================================

/** Edit label dialog */
interface LabelEditDialog extends SingleUseDialogBase {
    setLabelColor(id: string | number, fg: string, bg: string): void;
}
