/**
 * Type definitions for fox.FeedTree
 * Extends dijit.Tree (Tree interface from dojo.d.ts)
 */

interface FeedTree extends Tree {
    /** Construct a new FeedTree widget */
    new (props?: Record<string, unknown>, srcNodeRef?: Node | string): FeedTree;
    // ---- Internal state ----
    _openedNodes: Record<string, true>;
    _itemNodesMap: Record<string, _TreeNode[]>;

    // ---- Expanded state (localStorage) ----
    _saveExpandedNodes(): void;
    _initState(): void;

    // ---- Keyboard handling (overrides) ----
    _onContainerKeydown(): void;
    _onContainerKeypress(): void;

    // ---- Tree node creation ----
    _createTreeNode(args: {
        item: {
            id: string[];
            icon?: unknown[];
            unread: number;
            markedcounter: number;
            publishedcounter: number;
            auxcounter: number;
        };
    }): _TreeNode;

    // ---- Lifecycle ----
    postCreate(): void;

    // ---- Counter / display ----
    updateCounter(item: {
        id: string[];
        unread: number;
        markedcounter: number;
        publishedcounter: number;
        auxcounter: number;
    }): void;
    getTooltip(item: { updated?: string; error?: string }): string;
    getIconClass(item: unknown, opened: boolean): string;
    getLabelClass(item: { unread: number }): string;
    getRowClass(item: unknown): string;
    getLabel(item: { name: string }): string;

    // ---- Navigation / selection ----
    expandParentNodes(feed: number, is_cat: boolean, list: unknown[]): void;
    findNodeParentsAndExpandThem(
        feed: number, is_cat: boolean,
        root: unknown, parents: unknown[]
    ): boolean;
    selectFeed(feed: number, is_cat: boolean): void;
    getFeedCategory(feed: number): number | false;

    // ---- Feed operations ----
    setIcon(feed: number, is_cat: boolean, src: string): boolean;
    showLoading(feed: number, is_cat: boolean, show: boolean): boolean;
    hasCats(): boolean;
    collapseCat(id: number): void;

    // ---- Next / previous navigation ----
    getNextUnread(feed: number, is_cat: boolean): [number, boolean];
    getNextFeed(feed: number, is_cat: boolean, unread_only?: boolean): [number, boolean];
    getPreviousFeed(feed: number, is_cat: boolean, unread_only?: boolean): [number, boolean];

    // ---- Private helpers ----
    _nextTreeItemFromIndex(start: number, unread_only: boolean): unknown;
    _prevTreeItemFromIndex(start: number, unread_only: boolean): unknown;

    model: fox.FeedStoreModel;
}
