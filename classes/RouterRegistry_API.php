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
     */
    protected static array $definitions = [
        'getVersion'          => [API::class, 'getVersion'],
        'getApiLevel'         => [API::class, 'getApiLevel'],
        'login'               => [API::class, 'login'],
        'logout'              => [API::class, 'logout'],
        'isLoggedIn'          => [API::class, 'isLoggedIn'],
        'getUnread'           => [API::class, 'getUnread'],
        'getCounters'         => [API::class, 'getCounters'],
        'getFeeds'            => [API::class, 'getFeeds'],
        'getCategories'       => [API::class, 'getCategories'],
        'getHeadlines'        => [API::class, 'getHeadlines'],
        'updateArticle'       => [API::class, 'updateArticle'],
        'getArticle'          => [API::class, 'getArticle'],
        'getConfig'           => [API::class, 'getConfig'],
        'updateFeed'          => [API::class, 'updateFeed'],
        'catchupFeed'         => [API::class, 'catchupFeed'],
        'getPref'             => [API::class, 'getPref'],
        'getLabels'           => [API::class, 'getLabels'],
        'setArticleLabel'     => [API::class, 'setArticleLabel'],
        'unsubscribeFeed'     => [API::class, 'unsubscribeFeed'],
        'subscribeToFeed'     => [API::class, 'subscribeToFeed'],
        'getFeedTree'         => [API::class, 'getFeedTree'],
        'getFeedIcon'         => [API::class, 'getFeedIcon'],
    ];

    public function __construct() {
        $this->routes = self::$definitions;
    }
}
