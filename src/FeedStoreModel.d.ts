/**
 * Item structure used in dojo.data stores for feed/category tree nodes.
 */

declare interface _FeedStoreItem {
    id: string;
    bare_id: number;
    auxcounter: number;
    name: string;

    // only if checkbox tree (PrefFeedTree)
    checkbox?: boolean;

    unread: number;
    error: string;
    icon: string;
    param: string;
    updates_disabled: 0 | 1;
    markedcounter?: number;
    publishedcounter?: number;

    /* item may contain other items, what fun! */
    items?: _FeedStoreItem[];

    /* labels only */
    bg_color?: string;
    fg_color?: string;

    updated?: string;
}

// wrapped into arrays like dojo does at runtime
declare type FeedStoreItem = DeepDojoWrap<_FeedStoreItem>;


declare interface FeedModelStore extends ItemFileWriteStore {
    _arrayOfAllItems: FeedStoreItem[];
    _itemsByIdentity: FeedStoreItem[];
    _arrayOfTopLevelItems: FeedStoreItem[];
}

declare interface FeedStoreModel extends ForestStoreModel {
  /** Construct a new FeedTree widget */
  new (props?: Record<string, unknown>, srcNodeRef?: Node | string): FeedStoreModel;

  /**
   * Get items belonging to a category by its id.
   */
  getItemsInCategory(id: string): FeedStoreItem[] | undefined;

  /**
   * Get a tree item (feed or category) by its identity id.
   */
  getItemById(id: string): FeedStoreItem | undefined;

  /**
   * Get a value from a feed or category item.
   * @param feed The feed or category id (numeric id, without prefix)
   * @param is_cat Whether the item is a category
   * @param key The property key to retrieve
   */
  getFeedValue(feed: number | string, is_cat: boolean, key: string): any;

  /**
   * Get the name of a feed or category.
   * @param feed The feed or category id
   * @param is_cat Whether the item is a category
   */
  getFeedName(feed: number | string, is_cat: boolean): string | undefined;

  /**
   * Get the unread count of a feed or category.
   * @param feed The feed or category id
   * @param is_cat Whether the item is a category
   * @returns Unread count, or -1 if unavailable
   */
  getFeedUnread(feed: number | string, is_cat: boolean): number;

  /**
   * Set the unread count of a feed or category.
   * @param feed The feed or category id
   * @param is_cat Whether the item is a category
   * @param unread The unread count to set
   */
  setFeedUnread(feed: number | string, is_cat: boolean, unread: number): any;

  /**
   * Set a value on a feed or category item.
   * @param feed The feed or category id
   * @param is_cat Whether the item is a category
   * @param key The property key to set
   * @param value The value to set
   */
  setFeedValue(
    feed: number | string,
    is_cat: boolean,
    key: string,
    value: string | number
  ): any;

  /**
   * Check whether the store contains categories.
   */
  hasCats(): boolean;

  store: FeedModelStore;
}
