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

// DOM prototype extensions moved to dom-extensions.d.ts


// these two are injected by Router_Index & Router_Prefs since we need them ASAP to prevent flashes on page load
declare var __default_light_theme: string;
declare var __default_dark_theme: string;

declare var UtilityApp: {
    init()
}

// plugins use this to expose methods in global context
declare var Plugins: {
    [key: string]: any;
};

declare const BUILD_CACHE_VERSION: string;
declare const BUILD_VERSION: string;
declare const BUILD_MANIFEST_ASSETS: [];
