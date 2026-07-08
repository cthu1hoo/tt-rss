/** forbidden to login */
type ACCESS_LEVEL_DISABLED         = -2;

/** can't subscribe to new feeds, feeds are not updated */
type ACCESS_LEVEL_READONLY     = -1;

/** no restrictions, regular user */
type ACCESS_LEVEL_USER             = 0;

/** not used, same as regular user */
type ACCESS_LEVEL_POWERUSER        = 5;

/** has administrator permissions */
type ACCESS_LEVEL_ADMIN            = 10;

/** used by self::user_modify() to keep current access level */
type ACCESS_LEVEL_KEEP_CURRENT = -1024;

type ACCESS_LEVELS = ACCESS_LEVEL_DISABLED | ACCESS_LEVEL_READONLY | ACCESS_LEVEL_USER | ACCESS_LEVEL_POWERUSER | ACCESS_LEVEL_ADMIN | ACCESS_LEVEL_KEEP_CURRENT;
