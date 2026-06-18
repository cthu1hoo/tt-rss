/**
 * Inferred types for global dojo and dijit objects
 * based on usages across src/ in the tt-rss project.
 *
 * These are DOJO 1.x / Dijit 1.x global types, inferred from
 * how the application code actually uses them.
 */

// ============================================================================
// AMD LOADER — define() / require()
// ============================================================================

/**
 * AMD define function (global, from dojo/_base/loader or dojo/requirejs).
 * Usage: `define(["dep1", "dep2"], function (dep1, dep2) { ... })`
 * Module callbacks receive any type (constructors, objects, functions).
 */
declare function define(
    deps: string[],
    callback: {} | CallableFunction
): void;

/**
 * AMD require function (global, from dojo/_base/loader or dojo/requirejs).
 * Usage: `require(["dep1", "dep2"], function (dep1, dep2) { ... })`
 * Module callbacks receive any type (constructors, objects, functions).
 */
declare function require(
    deps: string[],
    callback: {} | CallableFunction
): void;

// ============================================================================
// DOJO GLOBAL
// ============================================================================

interface DojoNodeList extends Array<Node> {
    /** Map each node through a function, returning new NodeList */
    map<T>(callback: (node: Node, index: number, arr: Node[]) => T): T[];
}

/**
 * IoArgs — arguments object passed to xhr load/error callbacks.
 * Contains the XMLHttpRequest and request metadata.
 */
interface IoArgs {
    /** The XMLHttpRequest object */
    xhr: XMLHttpRequest;
    /** Request URL */
    url: string;
    /** HTTP method */
    method: string;
    /** Request body */
    postData?: string;
    /** Expected response format */
    handleAs: string;
    /** Request timeout in ms */
    timeout?: number;
    /** Request headers */
    headers?: Record<string, string>;
    /** Original args passed to xhrPost */
    args?: Record<string, unknown>;
    /** HTTP status code */
    status?: number;
    /** HTTP status text */
    statusText?: string;
}

declare var dojo: DojoStatic;

interface DojoStatic {
    // ---- Core / Class Declaration / Module Loading ----

    /**
     * Legacy synchronous module loader (deprecated in favor of AMD require).
     * Usage: `dojo.require("dojo.string")`
     */
    require(moduleId: string): void;

    // ---- Core / DOM ----
    /** Reference to the current document */
    doc: Document;

    /**
     * Create a new DOM element.
     * Usage: `dojo.create("i", { className: "...", innerHTML: "..." })`
     */
    create<K extends keyof HTMLElementTagNameMap>(
        tagName: K,
        attrs?: Partial<HTMLElementTagNameMap[K]> & Record<string, unknown>,
        container?: Node | string,
        position?: "only" | "first" | "last" | "before" | "after" | number
    ): HTMLElementTagNameMap[K];
    create(
        tagName: string,
        attrs?: Record<string, unknown>,
        container?: Node | string,
        position?: "only" | "first" | "last" | "before" | "after" | number
    ): HTMLElement;

    /** Destroy a DOM node and its children */
    destroy(node: Node | string): void;

    // ---- Query / Traversal ----
    /**
     * Query for elements using CSS selectors.
     * Overload with context: `dojo.query("[widgetid]", containerDomNode)`
     */
    query(selector: string): DojoNodeList;
    query(selector: string, context: Node | string): DojoNodeList;

    // ---- Event / Signal ----
    /**
     * Connect a handler to an event/signal.
     * Usage: `dojo.connect(obj, "eventName", handler)`
     *        `dojo.connect(obj, "eventName", null, handler)` (on(obj) style)
     * Returns a handle string/number used by `dojo.disconnect`.
     * Event handler argument types vary by event and object — typed as `any[]`.
     */
    connect(
        obj: unknown,
        event: string,
        handler: (...args: any[]) => void
    ): string | number;
    connect(
        obj: unknown,
        event: string,
        context: null,
        handler: (...args: any[]) => void
    ): string | number;

    /** Disconnect a previously connected handler */
    disconnect(handle: string | number): void;

    // ---- Data / Serialization ----
    /** Convert an object to a URL-encoded query string */
    objectToQuery(obj: Record<string, unknown>): string;

    /** Convert a URL-encoded query string to an object */
    queryToObject(query: string): Record<string, string>;

    /** Convert a form element to a plain object (non-dijit form) */
    formToObject(form: string | HTMLFormElement): Record<string, unknown>;

    /** Convert a form element to JSON string */
    formToJson(form: string | HTMLFormElement): string;

    /** Convert a form element to a URL-encoded query string */
    formToQuery(form: string | HTMLFormElement): string;

    /** JSON.stringify wrapper */
    toJson(obj: unknown): string;

    // ---- Parser ----
    /**
     * Parse Dojo widgets declared via `dojoType` attributes in HTML.
     * Can parse a string ID, a DOM node, or an HTML string.
     */
    parser: {
        parse(
            nodeOrIdOrHtml: string | Node | HTMLElement | HTMLLIElement | string,
            scope?: unknown
        ): Promise<unknown[]> | unknown[];
    };

    // ---- XHR ----
    /**
     * Send an HTTP POST request.
     * Returns an XMLHttpRequest object (promises not used in this codebase).
     */
    xhrPost(
        args: {
            url: string;
            postData?: string;
            content?: string|object;
            load?: (response: string, ioArgs: IoArgs) => void;
            error?: (response: unknown, ioArgs: IoArgs) => void;
            handleAs?: "json" | "text" | "xml" | "script" | "json-script" | "json-indirect" | "javascript" | "text" | "xml";
            sync?: boolean;
            timeout?: number;
            headers?: Record<string, string>;
        }
    ): XMLHttpRequest;

    // ---- Data Store ----
    data: {
        /**
         * ItemFileWriteStore — a read/write data store backed by JSON.
         * Used as a base class for custom stores and for creating feed filter stores.
         */
        ItemFileWriteStore: ItemFileWriteStoreConstructor;
    };

    // ---- HTML (legacy, rarely used) ----
    html: {
        /** Set innerHTML of an element (legacy API, largely superseded) */
        set(
            node: Node | string,
            value: string,
            options?: Record<string, unknown>
        ): void;
    };
}

/** Constructor for dojo.data.ItemFileWriteStore */
interface ItemFileWriteStoreConstructor {
    new (args: { url?: string; data?: Record<string, unknown> }): ItemFileWriteStore;
}

// Create a generic mapping type that wraps all fields into single-item arrays
// (this is a thing in ancient dojo where all fields of data records convert into arrays)
type DojoInternalRecord<T> = {
    [K in keyof T]: [T[K]];
};

// same but for containers containing child items of same type
declare type DeepDojoWrap<T> = {
    [K in keyof T]: T[K] extends any[]
        ? DeepDojoWrap<T[K][number]>[] // If it's a child list, convert it to a list of wrapped children
        : [T[K]];                      // If it's a primitive field, wrap it in a single-item array
};

type StorePrimitive = string | number | boolean | null;

interface ItemFileWriteStore {
    _itemsByIdentity: unknown[];
    _arrayOfAllItems: unknown[];
    _arrayOfTopLevelItems: unknown[];
    /** Fetch items from the store */
    getItems(query: unknown, callback: (items: unknown[]) => void): void;
    /** Get an attribute value from an item */
    get(item: unknown, attr: string): unknown;
    /** Get all attribute names for an item */
    identity(item: unknown): string;
    /** Get all labels for an item */
    getLabel(item: unknown): string;
    /** Check if an item matches a query */
    isItem(item: unknown): boolean;
    /** Check if an item matches a query */
    isItemMatch(item: unknown, queryAttrValue: unknown): boolean;
    /** Get all items matching a query */
    getItems(query: Record<string, unknown>): unknown[];
    /** Create a new item */
    newItem(attrs: Record<string, unknown>): unknown;
    /** Delete an item */
    deleteItem(item: unknown): void;
    /** Save the store */
    save(): void;
    /** Undo last save */
    cancel(): void;
    /** Get all items */
    getFeatures(): Record<string, boolean>;
    /** Get an attribute value */
    getValues(item: unknown, attr: string): unknown[];
    getValue<T = StorePrimitive>(item: any, attribute: string, defaultValue?: T): T;

    setValue(item: any, attribute: string, value: unknown);

    _saveEverything: (
        saveSuccess: (response: string, ioArgs: any) => void,
        saveFail: (response: unknown, ioArgs: any) => void,
        storeData: string) => void;
}

// ============================================================================
// DIJIT GLOBAL
// ============================================================================

type FormValue = string | number | boolean | Date | string[] | number[];

// ---- Widget Base ----
/** Base Dijit widget interface inferred from usage */
interface DijitWidget {
    /** The DOM node owned by this widget */
    domNode: HTMLElement;

    /**
     * Get or set a widget property.
     * Single-arg: getter → returns the property value.
     * Two-arg: setter → returns `this` for chaining.
     * Commonly used properties in this codebase:
     *   - 'value' (form widgets)
     *   - 'content' (ContentPane, Dialog)
     *   - 'checked' (CheckBox)
     *   - 'disabled' (all widgets)
     *   - 'design' (ContentPane)
     *   - 'region' (ContentPane in TabContainer)
     */

    attr(name: 'value'): number|string|boolean;

    attr(name: string): unknown;
    attr(name: string, value: unknown): this;

    /** Destroy the widget and its children */
    destroyRecursive(): void;

    /** Destroy child widgets */
    destroyDescendants(): void;

    /** Resize the widget (for layout containers) */
    resize(): void;

    /** Show the widget (Dialog, Tooltip) */
    show(): void;

    /** Hide the widget (Dialog, Tooltip) */
    hide(): void;

    /** Set focus on the widget */
    focus(): void;

    /** Initialize the widget (called after construction) */
    startup(): void;

    /** Get or set a widget property */
    attr(name: string): unknown;
    attr(name: string, value: unknown): this;

    /** Validate form widget value */
    validate(): boolean;

    /** Set/get widget option */
    option(name: string): unknown;
    option(name: string, value: unknown): this;

    setValues(values: object): void;

    /** Get all form values */
    getValues(): Record<string, string | number | boolean>;
    // ^ possibly could also return more complex stuff
    // i.e. Record<string, FormValue>;

    selectChild(child: DijitWidget|Element): void;

    update(args: object): void;

    /** Add a child widget */
    addChild(child: DijitWidget, before?: Node): void;

    /** Remove a child widget */
    removeChild(child: DijitWidget): void;

    /** Reload widget content */
    reload(): void;

    /** Call the superclass method with the same name */
    inherited(args: IArguments): any;
    inherited(args: IArguments, trueArgs: any[]): any;

    /** Connects a DOM element or widget event to a callback */
    connect(target: any, method: string | Function, callback: string | Function): any
}

// ---- Dialog ----
interface Dialog extends DijitWidget {
    /** Show the dialog */
    show(): void;
    /** Hide the dialog */
    hide(): void;
    /** Dialog content property */
    attr(name: 'content'): string;
    attr(name: 'content', value: string): this;

    /** Specific Dialog getter: 'value' returns an object hash of form fields
        a simple dialog with one field may also return a primitive type i.e. string */
    attr(name: 'value'): Record<string, number|string|boolean>;

    attr(name: string): unknown;
    attr(name: string, value: unknown): this;
    /** Fired when dialog is shown */
    onShow?: () => void;
}

interface DialogConstructor {
    new (props?: Record<string, unknown>): Dialog;
}

// ---- Menu System ----
interface Menu extends DijitWidget {
    row_id: number;

    /** Add a child item to the menu */
    addChild(child: MenuItem | MenuSeparator | PopupMenuItem, beforeNode?: Node): void;
    /** Bind the menu to a DOM node (for context menus) */
    bindDomNode(node: Node): void;
    /** Open the menu */
    show(x?: number, y?: number): void;
    /** Close the menu */
    hide(): void;

    currentTarget: Element;
    /** Selected menu item */
    item: MenuItem;
    /** Owner menu (for submenus) */
    ownerMenu: Menu;
    /** Initialize the menu */
    startup(): void;

    // it's a a hack but overriding item itself is worse and defining i.e. FeedMenu is too much effort
    _customPayload?: FeedStoreItem;
}

interface MenuConstructor {
    new (props?: { ownerMenu?: Menu; id?: string; targetNodeIds?: string[]; selector?: string }): Menu;
}

interface MenuItemConstructor {
    new (props?: {
        ownerMenu?: Menu;
        getParent?: () => Menu;
        label?: string;
        onClick?: (this: MenuItem, event: MouseEvent) => void;
        labelId?: number;
    }): MenuItem;
}

interface MenuItem extends DijitWidget {
    label: string;
    labelId?: number;
    row_id: number;
    /** Get parent menu */
    getParent(): Menu;
    /** Constructor with label and/or onClick */
    new (props: { label?: string; onClick?: (event: MouseEvent) => void }): MenuItem;
}

interface MenuSeparator extends DijitWidget {}

interface MenuSeparatorConstructor {
    new (): MenuSeparator;
}

interface PopupMenuItem extends DijitWidget {
    /** Constructor with label and popup menu */
    new (props: { label?: string; popup?: Menu }): PopupMenuItem;
}

interface PopupMenuItemConstructor {
    new (props: { label?: string; popup?: Menu }): PopupMenuItem;
}

// ---- Tree ----
interface DndSource {
    /** The actual dijit/Tree instance controlling this source */
    tree: Tree;
    /** The state of the item being moved ("Moved", "Copied", or empty) */
    sourceState: "Moved" | "Copied" | "";
    /** Returns an array of the Tree Node widgets currently being dragged */
    getSelectedTreeNodes(): TreeNodeWidget[];

    /**
     * Determines whether items should be copied or moved.
     * Clobbered to always return false to completely disable copying.
     */
    copyState?(keyPressed?: boolean): boolean;

        /**
     * Iterates over all currently selected/dragged items.
     * @param callback Function executed for each item.
     * @param scope Optional execution context object.
     */
    forInSelectedItems(
        callback: (item: DndContainerItem, id: string, map: any) => void,
        scope?: any
    ): void;

    /**
     * Dojo's built-in framework method to call the parent class implementation.
     * In this case, it calls the original onDndDrop logic.
     */
    inherited(args: IArguments): any;
}

interface DndContainerItem {
    /** The raw drag-and-drop data type array (e.g., ["treeNode"]) */
    type: string[];
    /** The actual runtime data payload */
    data: TreeNodeWidget;
}

interface Tree extends DijitWidget {
    /** Tree model */
    model: ForestStoreModel;
    /** Tree store */
    store: ItemFileWriteStore;
    /** Tree item */
    item: unknown;

    /** Enables/disables use of cookies for state saving. True by default. */
    persist: boolean;

    /** also related to persist */
    cookieName: string;

    reload(): void;

    _expandNode(node: _TreeNode): void;
    _collapseNode(node: _TreeNode): void;
    focusNode(node: _TreeNode): void;

    set(key: string, nodes: _TreeNode[]): void;

    getNodesByItem(item: unknown): _TreeNode[];

    // ---- Drag & drop ----
    onDndDrop(
        this: DndSource,
        source: DndSource,
        nodes: HTMLElement[],
        copy: boolean): void;

    checkItemAcceptance(
        this: DndSource,
        /** The DOM element of the row being hovered over */
        target: HTMLElement,
        /** The DnD source manager sending the items */
        source: DndSource,
        position: "before" | "after" | "over" | "append"
    ): boolean;
}

interface TreeConstructor {
    new (props?: Record<string, unknown>): Tree;
}

interface _TreeNode extends DijitWidget {
    /** Loading indicator node */
    loadingNode: HTMLElement;
    /** Counter nodes for display */
    markedCounterNode: HTMLSpanElement;
    publishedCounterNode: HTMLSpanElement;
    auxCounterNode: HTMLSpanElement;
    unreadCounterNode: HTMLSpanElement;
    /** The tree this node belongs to */
    tree: Tree;
    /** The tree item this node represents */
    item: unknown;
    /** Row ID */
    row_id: string | number;
    /** Get the parent TreeNode */
    getParent(): _TreeNode | null;
    /** Label display node */
    labelNode: HTMLElement;
    /** Expand/collapse indicator node */
    expandoNode: HTMLElement;
    /** Context menu */
    _menu: Menu | null;
    /** icon, optional, specific to FeedTree, etc */
    iconNode?: HTMLElement;
    /** row item belongs to */
    rowNode: HTMLElement;

    isExpanded: boolean;

    /** True if this node can contain child nodes */
    isFolder: boolean;
}

interface _TreeNodeConstructor {
    new (args: { tree: Tree; item: unknown }): _TreeNode;
}

interface ForestStoreModel {
    /** The underlying data store */
    store: ItemFileWriteStore;
    /** Query to filter items */
    query: Record<string, unknown>;
    /** Label attribute */
    labelAttr?: string;
    /** Children attribute */
    childrenAttr?: string;
    /** Whether to fetch children lazily */
    fetchChildren?: boolean;
    /** Get children of an item */
    getChildren(parent: unknown): unknown[];
    /** Get label for an item */
    getLabel(item: unknown): string;
    /** Whether an item is a container (has children) */
    isItem(item: unknown): boolean;
    /** Whether an item is a leaf */
    isLeaf(item: unknown): boolean;
    /** Whether an item is a container (has children) */
    mayHaveChildren(item: unknown): boolean;
}

interface ForestStoreModelConstructor {
    new (props: {
        store: ItemFileWriteStore;
        query?: Record<string, unknown>;
        labelAttr?: string;
        childrenAttr?: string;
        fetchChildren?: boolean;
    }): ForestStoreModel;
}

// ---- TreeStoreModel (dijit/tree/TreeStoreModel) ----
/**
 * TreeStoreModel — a tree model backed by a TreeStore (as opposed to ItemFileWriteStore).
 * Base class for CheckBoxStoreModel.
 */
interface TreeStoreModel {
    /** The underlying data store */
    store: unknown;
    /** Root item (may be a synthetic item, not necessarily a store item) */
    root: unknown;
    /** Query to filter items */
    query: Record<string, unknown>;
    /** Label attribute name */
    labelAttr?: string;
    /** Children attribute name */
    childrenAttr?: string;
    /** Whether to fetch children lazily */
    fetchChildren?: boolean;
    /** Get children of an item */
    getChildren(parent: unknown, callback: (children: unknown[]) => void, errback?: (err: unknown) => void): void;
    /** Get label for an item */
    getLabel(item: unknown): string;
    /** Whether an item is a container (has children) */
    mayHaveChildren(item: unknown): boolean;
    /** Get identity of an item */
    getIdentity(item: unknown): string;
}

interface TreeStoreModelConstructor {
    new (props?: Record<string, unknown>): TreeStoreModel;
}

// ---- CheckBoxStoreModel (lib/CheckBoxStoreModel) ----
/**
 * CheckBoxStoreModel — extends TreeStoreModel with checkbox state management.
 * Maintains parent-child checkbox relationships in the store.
 */
interface CheckBoxStoreModel extends TreeStoreModel {
    /** If true, every node in the tree will receive a checkbox */
    checkboxAll: boolean;
    /** The default state applied to every checkbox (true/false/undefined) */
    checkboxState: boolean | undefined;
    /** If true, the root node will receive a checkbox */
    checkboxRoot: boolean;
    /** If true, strict parent-child checkbox relation is maintained */
    checkboxStrict: boolean;
    /** The attribute name that specifies checkbox initial state on store items */
    checkboxIdent: string;

    /** Update the checkbox state for an item and propagate to children */
    updateCheckbox(storeItem: unknown, newState: boolean): void;
    /** Set all items to the given checked state */
    setAllChecked(checked: boolean): void;
    /** Set checkbox state for an array of items */
    setCheckboxState(items: unknown[], checked: boolean): void;
    /** Get all items that are checked */
    getCheckedItems(): unknown[];
    /** Get the current checkbox state for an item */
    getCheckboxState(storeItem: unknown): boolean | undefined;
    /** Callback whenever a checkbox state has changed */
    onCheckboxChange(storeItem: unknown): void;
}

interface CheckBoxStoreModelConstructor {
    new (props?: Record<string, unknown>): CheckBoxStoreModel;
}

// ---- CheckBoxTree (lib/CheckBoxTree) ----
/**
 * CheckBoxTree — extends dijit.Tree with checkbox support on each node.
 * Requires a model that supports dojo.data.Write (e.g., CheckBoxStoreModel).
 */
interface CheckBoxTree extends Tree {
    /** Callback when a checkbox tree node is checked */
    onNodeChecked(storeItem: unknown, treeNode: _TreeNode): void;
    /** Callback when a checkbox tree node is unchecked */
    onNodeUnchecked(storeItem: unknown, treeNode: _TreeNode): void;

    /** Handle checkbox click events */
    _onClick(nodeWidget: _TreeNode, e: MouseEvent): void;
    /** Process notification of a change to a checkbox state (triggered by the model) */
    _onCheckboxChange(storeItem: unknown): void;
    /** Lifecycle hook — validates store and subscribes to model events */
    postCreate(): void;
    /** Create a new CheckBoxTreeNode instance */
    _createTreeNode(args: Record<string, unknown>): _TreeNode;
}

interface CheckBoxTreeConstructor {
    new (props?: Record<string, unknown>): CheckBoxTree;
}

// ---- _CheckBoxTreeNode (lib/_CheckBoxTreeNode) ----
/**
 * _CheckBoxTreeNode — extends _TreeNode with a checkbox element.
 * Created by CheckBoxTree via _createTreeNode().
 */
interface _CheckBoxTreeNode extends _TreeNode {
    /** Local reference to the checkbox DOM element */
    _checkbox: HTMLElement | null;
    /** Create the checkbox element on this node */
    _createCheckbox(): void;
    /** Lifecycle hook — creates the checkbox after instantiation */
    postCreate(): void;
}

interface _CheckBoxTreeNodeConstructor {
    new (args: { tree: CheckBoxTree; item: unknown }): _CheckBoxTreeNode;
}

// ---- Layout ----
interface TabContainer extends DijitWidget {
    /** Select a child pane by widget reference */
    selectChild(child: ContentPane): void;
    /** Select a child pane by ID */
    selectChild(child: string): void;
}

interface TabContainerConstructor {
    new (props?: Record<string, unknown>): TabContainer;
}

interface ContentPane extends DijitWidget {
    /** Set/get the content (HTML string) */
    attr(name: 'content'): string;
    attr(name: 'content', value: string): this;
    /** Set/get the design (sidebar / main) */
    attr(name: 'design'): 'sidebar' | 'main';
    attr(name: 'design', value: 'sidebar' | 'main'): this;
    /** Set/get the region (leading / trailing / top / bottom / center) */
    attr(name: 'region'): string;
    attr(name: 'region', value: string): this;
}

interface ContentPaneConstructor {
    new (props?: Record<string, unknown>): ContentPane;
}

// ---- Form Widgets ----
interface TextBox extends DijitWidget {
    attr(name: 'value'): string;
    attr(name: 'value', value: string): this;
}

interface TextBoxConstructor {
    new (props?: { name?: string; placeHolder?: string; value?: string }): TextBox;
}

interface ValidationTextBox extends TextBox {
    attr(name: 'value'): string;
    attr(name: 'value', value: string): this;
    /** Get all form values */
    getValues(): Record<string, string>;
    /** Set all form values */
    setValues(values: Record<string, string>): this;
}

interface ValidationTextBoxConstructor {
    new (props?: {
        name?: string;
        required?: string;
        validate?: boolean;
        placeHolder?: string;
        value?: string;
        id?: string;
    }): ValidationTextBox;
}

interface CheckBox extends DijitWidget {
    attr(name: 'checked'): boolean;
    attr(name: 'checked', value: boolean): this;
    attr(name: 'value'): string;
    attr(name: 'value', value: string): this;
}

interface CheckBoxConstructor {
    new (props?: { name?: string; type?: string; checked?: boolean }): CheckBox;
}

interface Button extends DijitWidget {
    /** Execute the button's action */
    execute(): void;
}

interface ButtonConstructor {
    new (props?: { onclick?: () => void; type?: string }): Button;
}

interface SimpleTextarea extends DijitWidget {
    attr(name: 'value'): string;
    attr(name: 'value', value: string): this;
}

interface SimpleTextareaConstructor {
    new (props?: { rows?: number; disabled?: boolean; value?: string; name?: string }): SimpleTextarea;
}

interface DropDownButton extends DijitWidget {
    /** Open the dropdown */
    openDropDown(): void;
    /** Close the dropdown */
    closeDropDown(): void;
}

interface DropDownButtonConstructor {
    new (props?: Record<string, unknown>): DropDownButton;
}

interface ComboButton extends DijitWidget {
    /** Open the popup */
    openPopup(): void;
    /** Close the popup */
    closePopup(): void;
}

interface ComboButtonConstructor {
    new (props?: Record<string, unknown>): ComboButton;
}

interface Select extends DijitWidget {
    attr(name: 'value'): string;
    attr(name: 'value', value: string): this;
    getOptions(): object[];
    removeOption(index: number): void;
    addOption(option: object): void;
}

interface SelectConstructor {
    new (props?: Record<string, unknown>): Select;
}

// ---- Toolbar ----
interface Toolbar extends DijitWidget {
    /** Get all form-like values from the toolbar */
    getValues(): Record<string, string|number|boolean>;
    /** Set all form-like values on the toolbar */
    setValues(values: Record<string, unknown>): this;
}

interface ToolbarConstructor {
    new (props?: Record<string, unknown>): Toolbar;
}

// ---- Tooltip ----
interface Tooltip extends DijitWidget {
    /** Show the tooltip */
    show(): void;
    /** Hide the tooltip */
    hide(): void;
}

interface TooltipConstructor {
    new (props?: { connectId?: string; position?: string }): Tooltip;
}

// ---- InlineEditBox ----
interface InlineEditBox extends DijitWidget {
    /** Get current value */
    attr(name: 'value'): string;
    attr(name: 'value', value: string): this;
}

interface InlineEditBoxConstructor {
    new (props?: { width?: string; autoSave?: boolean }): InlineEditBox;
}

// ---- ColorPalette ----
interface ColorPalette extends DijitWidget {
    attr(name: 'value'): string;
    attr(name: 'value', value: string): this;
}

interface ColorPaletteConstructor {
    new (props?: Record<string, unknown>): ColorPalette;
}

// ============================================================================
// DIJIT STATIC (top-level references only)
// ============================================================================

declare var dijit: DijitStatic;

interface DijitStatic {
    // ---- Widget Registry ----
    /**
     * Get a widget by its DOM node ID.
     * Returns any Dijit widget type (Dialog, Tree, Menu, form widgets, etc.)
     * or `undefined` if not found.
     */
    byId<T extends DijitWidget = DijitWidget>(id: string): T | undefined;

    /**
     * Get the widget instance that owns a DOM node.
     * Used to find the enclosing dijit widget from a raw DOM element.
     */
    getEnclosingWidget(node: Node | string): DijitWidget | undefined;

    /**
     * Get a widget from a DOM node (reverse of dijit.byId).
     * Usage: `dojo.query("[widgetid]", ...).map(dijit.byNode)`
     */
    byNode(node: Node): DijitWidget | undefined;

    // ---- Registry (not used in this codebase, but available) ----
    registry: {
        /** Iterate over all registered widgets */
        forEach(callback: (widget: DijitWidget, index: number, arr: DijitWidget[]) => void): void;
        /** Get widget by ID */
        get<T extends DijitWidget = DijitWidget>(id: string): T | undefined;
        /** All registered widgets */
        toArray(): DijitWidget[];
    };

    // ---- Dialog ----
    Dialog: DialogConstructor;

    // ---- Menu System ----
    Menu: MenuConstructor;
    MenuItem: MenuItemConstructor;
    MenuSeparator: MenuSeparatorConstructor;
    PopupMenuItem: PopupMenuItemConstructor;

    // ---- Tree ----
    Tree: TreeConstructor;
    _FreeNode: _TreeNodeConstructor;
    _TreeNode: _TreeNodeConstructor;
    tree: {
        ForestStoreModel: ForestStoreModelConstructor;
        TreeStoreModel: TreeStoreModelConstructor;
        CheckBoxStoreModel: CheckBoxStoreModelConstructor;
    };

    // ---- Layout ----
    layout: {
        /** TabContainer — used via dojoType in HTML */
        TabContainer: TabContainerConstructor;
        /** ContentPane — used via dojoType in HTML */
        ContentPane: ContentPaneConstructor;
    };

    // ---- Form Widgets ----
    form: {
        /** TextBox — basic text input */
        TextBox: TextBoxConstructor;
        /** ValidationTextBox — text input with validation */
        ValidationTextBox: ValidationTextBoxConstructor;
        /** CheckBox — checkbox input */
        CheckBox: CheckBoxConstructor;
        /** Button — styled button */
        Button: ButtonConstructor;
        /** SimpleTextarea — simple textarea */
        SimpleTextarea: SimpleTextareaConstructor;
        /** DropDownButton — button that opens a dropdown */
        DropDownButton: DropDownButtonConstructor;
        /** ComboButton — button with popup menu */
        ComboButton: ComboButtonConstructor;
        /** Select — dropdown select */
        Select: SelectConstructor;
    };

    // ---- Toolbar ----
    Toolbar: ToolbarConstructor;

    // ---- Tooltip ----
    Tooltip: TooltipConstructor;

    // ---- InlineEditBox ----
    InlineEditBox: InlineEditBoxConstructor;

    // ---- ColorPalette ----
    ColorPalette: ColorPaletteConstructor;
}

// ============================================================================
// INLINED NAMESPACE HELPERS
// ============================================================================

declare namespace dijit.tree {
    // interface ForestStoreModel extends DijitStatic['tree']['ForestStoreModel'] {}
    // const ForestStoreModel: DijitStatic['tree']['ForestStoreModelConstructor'];
}

declare namespace dijit.form {
    // Form widgets are already defined under DijitStatic.form
}

declare namespace dijit.layout {
    // Layout widgets are already defined under DijitStatic.layout
}
