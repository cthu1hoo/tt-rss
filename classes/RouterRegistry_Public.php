<?php
/**
 * PublicRouterRegistry registers all public (public.php) routes via a
 * predefined route map. Handlers are instantiated lazily on invoke().
 *
 * Generated from classes/Handler_Public.php — do not edit manually.
 */
class RouterRegistry_Public extends RouterRegistry {
    /**
     * @var array<string, array{class-string, string}>
     *
     * routes should be defined in lowercase
     */
    protected static array $definitions = [
        'rss'             => [Handler_Public::class, 'rss'],
        'login'           => [Handler_Public::class, 'login'],
        'forgotpass'      => [Handler_Public::class, 'forgotpass'],
        'dbupdate'        => [Handler_Public::class, 'dbupdate'],
        'getprofiles'     => [Handler_Public::class, 'getProfiles'],
        'cached_redirect' => [Handler_Public::class, 'cached_redirect'],
        'cached'          => [Handler_Public::class, 'cached'],
        'feed_icon'       => [Handler_Public::class, 'feed_icon'],
        'pluginhandler'   => [Handler_Public::class, 'pluginhandler'],
        'healthcheck'     => [Handler_Public::class, 'healthcheck'],
        'metrics'         => [Handler_Public::class, 'metrics'],
    ];

    public function __construct() {
        $this->routes = self::$definitions;
    }
}
