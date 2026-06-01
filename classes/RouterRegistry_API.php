<?php
/**
 * APIRouterRegistry registers all API routes via a predefined
 * route map. Handlers are instantiated lazily on invoke().
 *
 * Generated from classes/API.php — do not edit manually.
 */
class RouterRegistry_API extends RouterRegistry {
    /**
     * @var array<string, array{class-string, string}>
     *
     * routes should be defined in lowercase
     */
    protected static array $definitions = [
        'getversion'          => [API::class, 'getVersion'],
        'getapilevel'         => [API::class, 'getApiLevel'],
        'login'               => [API::class, 'login'],
        'logout'              => [API::class, 'logout'],
        'isloggedin'          => [API::class, 'isLoggedIn'],
        'getunread'           => [API::class, 'getUnread'],
        'getcounters'         => [API::class, 'getCounters'],
        'getfeeds'            => [API::class, 'getFeeds'],
        'getcategories'       => [API::class, 'getCategories'],
        'getheadlines'        => [API::class, 'getHeadlines'],
        'updatearticle'       => [API::class, 'updateArticle'],
        'getarticle'          => [API::class, 'getArticle'],
        'getconfig'           => [API::class, 'getConfig'],
        'updatefeed'          => [API::class, 'updateFeed'],
        'catchupfeed'         => [API::class, 'catchupFeed'],
        'getpref'             => [API::class, 'getPref'],
        'getlabels'           => [API::class, 'getLabels'],
        'setarticlelabel'     => [API::class, 'setArticleLabel'],
        'unsubscribefeed'     => [API::class, 'unsubscribeFeed'],
        'subscribetofeed'     => [API::class, 'subscribeToFeed'],
        'getfeedtree'         => [API::class, 'getFeedTree'],
        'getfeedicon'         => [API::class, 'getFeedIcon'],
        '/*'                  => [API::class, 'index'],
    ];

    public function __construct() {
        $this->routes = self::$definitions;
    }
}
