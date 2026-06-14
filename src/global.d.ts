declare var fox: {
    /**
     * Create a SingleUseDialog instance.
     * The return type is inferred from the config object passed in.
     */
    SingleUseDialog<T extends SingleUseDialogBase>(config: T): T;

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

declare var Plugins: any;
