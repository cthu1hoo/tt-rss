declare interface FeedStoreModel extends ForestStoreModel {
  /** Construct a new FeedTree widget */
  new (props?: Record<string, unknown>, srcNodeRef?: Node | string): FeedStoreModel;

  /**
   * Get items belonging to a category by its id.
   */
  getItemsInCategory(id: string): any[] | undefined;

  /**
   * Get a tree item (feed or category) by its identity id.
   */
  getItemById(id: string): any | undefined;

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
}
