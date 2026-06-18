// Config object type — base methods are injected at runtime, so optional here.
// Additional properties (dialog-specific methods) are allowed via index signature.
interface SingleUseDialogConfig {
    /** Dialog identifier */
    id?: string;
    /** Dialog title */
    title?: string;
    /** Dialog content (HTML string) */
    content?: string;
    /** Show the dialog (injected at runtime) */
    show?(): void;
    /** Hide the dialog (injected at runtime) */
    hide?(): void;
    /** Validate form fields (injected at runtime) */
    validate?(): boolean;
    /** Get/set dialog properties (injected at runtime) */

    // a simple dialog with one field may also return a primitive type i.e. string
    attr?(name: 'value'): Record<String, number|string|boolean>;

    attr?<T = unknown>(name: string): T;
    attr?<T = unknown>(name: string, value: T): T;
    /** Reference to the dialog's DOM node (injected at runtime) */
    domNode?: Element;
    // Allow arbitrary additional properties (dialog-specific methods/properties)
    [key: string]: unknown;
}

// Constructor type — callable and newable.
// Returns `any` so that JSDoc @type annotations can narrow to specific dialog types
// without triggering assignment errors.
interface SingleUseDialogCtor {
    (config: SingleUseDialogConfig): any;
    new (config: SingleUseDialogConfig): any;
}

declare var fox: {
    /**
     * Create a SingleUseDialog instance.
     * Use JSDoc @type annotation for the specific dialog variant.
     */
    SingleUseDialog: SingleUseDialogCtor;

    FeedTree: FeedTree;
    FeedStoreModel: FeedStoreModel;
}

/**
 * lib namespace — custom widgets defined in lib/ directory.
 */
declare var lib: {
    /** CheckBoxTree — tree with checkbox support */
    CheckBoxTree: CheckBoxTreeConstructor;
    /** _CheckBoxTreeNode — tree node with checkbox element */
    _CheckBoxTreeNode: _CheckBoxTreeNodeConstructor;
    /** CheckBoxStoreModel — store model with checkbox state management */
    CheckBoxStoreModel: CheckBoxStoreModelConstructor;
};

declare interface HTMLElement {
    value: string,
}

declare interface EventTarget {
    value: string,
}

declare interface ChildNode {
    offsetTop: any,
    offsetHeight: any,
    id: any,
}

declare interface Node {
    hide: Function,
    show: Function,
    hasClassName: Function,
    addClassName: Function,
    removeClassName: Function,
    toggleClassName: Function,
    setStyle: Function,
    style: any,
    toggle: Function,
    visible: Function,
    fadeOut: Function,
    fadeIn: Function,
    getAttribute: Function,
}

declare interface Array<T> {
    remove: Function,
    uniq: Function,
}

declare interface String {
    stripTags()
}

declare var __default_light_theme: string;
declare var __default_dark_theme: string;

declare var UtilityApp: {
    init()
}

declare var Plugins: {
    [key: string]: any;
};

declare const BUILD_CACHE_VERSION: string;
declare const BUILD_VERSION: string;
declare const BUILD_MANIFEST_ASSETS: [];
