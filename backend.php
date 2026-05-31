<?php
    set_include_path(__DIR__ ."/include" . PATH_SEPARATOR .
        get_include_path());

    require_once "autoload.php";

    $router = new Router_Backend();

    $router->handle_request($_REQUEST);

    // shortcut syntax for plugin methods (?op=plugin--pmethod&...params)
    /* if (str_contains($op, PluginHost::PUBLIC_METHOD_DELIMITER)) {
        list ($plugin, $pmethod) = explode(PluginHost::PUBLIC_METHOD_DELIMITER, $op, 2);

        // TODO: better implementation that won't modify $_REQUEST
        $_REQUEST["plugin"] = $plugin;
        $method = $pmethod;
        $op = "pluginhandler";
    } */

    // $op = str_replace(, "_", $op);

