<?php
class Router_Public extends Router {
    function handle_request(mixed $request) : void {
        require_once "sessions.php";

        Config::sanity_check();

        startup_gettext();

        if (!init_plugins()) return;

        $method = (string)clean($_REQUEST["op"] ?? "index");

        // shortcut syntax for public (exposed) methods (?op=plugin--pmethod&...params)
        $plugin = null;
        $pmethod = null;
        $args = $_REQUEST;

        if (str_contains($method, PluginHost::PUBLIC_METHOD_DELIMITER)) {
            list ($plugin, $pmethod) = explode(PluginHost::PUBLIC_METHOD_DELIMITER, $method, 2);
            $method = "pluginhandler";

            if ($plugin !== null) {
                $args["plugin"] = $plugin;
                $args["pmethod"] = $pmethod;
            }
        }

        $registry = new RouterRegistry_Public();

        if ($registry->hasRoute($method)) {
            try {
                $registry->invoke($method, $args, "");
            } catch (\Throwable $e) {
                // TODO return something more descriptive/fitting here

                Response::json(Errors::to_array(Errors::E_UNAUTHORIZED))->send();
            }
            return;
        } else {
            Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD))->send();
        }
    }
}
