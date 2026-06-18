/**
 * Type definitions for fox.FeedTree
 * Extends dijit.Tree (Tree interface from dojo.d.ts)
 */

interface FeedTreeNode extends _TreeNode {
    unreadCounterNode: HTMLElement;
    auxCounterNode: HTMLElement;
    markedCounterNode: HTMLElement;

    getParent(): FeedTreeNode;
    item: FeedStoreItem;
}

interface FeedTree extends Tree {
    /** Construct a new FeedTree widget */
    new (props?: Record<string, unknown>, srcNodeRef?: Node | string): FeedTree;
    // ---- Internal state ----
    _openedNodes: Record<string, true>;
    _itemNodesMap: Record<string, FeedTreeNode[]>;

    // ---- Expanded state (localStorage) ----
    _saveExpandedNodes(): void;
    _initState(): void;

    // ---- Keyboard handling (overrides) ----
    _onContainerKeydown(): void;
    _onContainerKeypress(): void;

    // ---- Tree node creation ----
    _createTreeNode(args: {
        tree: Tree,
        item: FeedStoreItem;
    }): _TreeNode;

    // ---- Lifecycle ----
    postCreate(): void;

    // ---- Counter / display ----
    updateCounter(item: FeedStoreItem): void;
    getTooltip(item: FeedStoreItem): string;
    getIconClass(item: FeedStoreItem, opened: boolean): string;
    getLabelClass(item: FeedStoreItem): string;
    getRowClass(item: FeedStoreItem): string;
    getLabel(item: FeedStoreItem): string;

    // ---- Navigation / selection ----
    expandParentNodes(feed: number, is_cat: boolean, list: FeedStoreItem[]): void;
    findNodeParentsAndExpandThem(
        feed: number, is_cat: boolean,
        root: FeedStoreItem | false, parents: FeedStoreItem[]
    ): boolean;
    selectFeed(feed: number, is_cat: boolean): void;

    // ---- Feed operations ----
    setIcon(feed: number, is_cat: boolean, src: string): boolean;
    showLoading(feed: number, is_cat: boolean, show: boolean): boolean;
    hasCats(): boolean;
    collapseCat(id: number): void;

    /** Custom method: edit a category by ID and item */
    editCategory(bareId: string | number, item: unknown): void;
    /** Custom method: remove a category */
    removeCategory(bareId: string | number, item: unknown): void;
    /** Custom method: collapse a category */
    collapseCat(bareId: string | number): void;
    /** get category id of feed */
    getFeedCategory(feed: number): number | false;

    // ---- Next / previous navigation ----
    getNextUnread(feed: number, is_cat: boolean): [number | false, boolean];
    getNextFeed(feed: number, is_cat: boolean, unread_only?: boolean): [number | false, boolean];
    getPreviousFeed(feed: number, is_cat: boolean, unread_only?: boolean): [number | false, boolean];

    // ---- Private helpers ----
    _nextTreeItemFromIndex(start: number, unread_only: boolean): unknown;
    _prevTreeItemFromIndex(start: number, unread_only: boolean): unknown;

    getNodesByItem(item: unknown): FeedTreeNode[];

    model: FeedStoreModel;
}
