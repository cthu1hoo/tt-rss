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
        if (str_contains($method, PluginHost::PUBLIC_METHOD_DELIMITER)) {
            list ($plugin, $pmethod) = explode(PluginHost::PUBLIC_METHOD_DELIMITER, $method, 2);
            $method = "pluginhandler";
        }

        $override = PluginHost::getInstance()->lookup_handler("public", $method);

        if ($override) {
            $handler = $override;
        } else {
            $args = $_REQUEST;
            if ($plugin !== null) {
                $args["plugin"] = $plugin;
                $args["pmethod"] = $pmethod;
            }
            $handler = new Handler_Public($args);
        }

        if (str_starts_with($method, "_")) {
            user_error("Refusing to invoke method $method which starts with underscore.", E_USER_WARNING);
            header("Content-Type: application/json");
            Response::json(Errors::to_array(Errors::E_UNAUTHORIZED))->send();

            return;
        }

        if (implements_interface($handler, "IHandler") && $handler->before($method)) {

            if ($method && method_exists($handler, $method)) {
                $reflection = new ReflectionMethod($handler, $method);

                if ($reflection->getNumberOfRequiredParameters() == 0) {
                    $handler->$method();
                } else {
                    user_error("Refusing to invoke method $method which has required parameters.", E_USER_WARNING);
                    header("Content-Type: application/json");
                    Response::json(Errors::to_array(Errors::E_UNAUTHORIZED))->send();
                }

                $handler->after();
                return;
            }
        }

        Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD))->send();
    }
}
