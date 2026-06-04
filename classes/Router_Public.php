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

            $args["plugin"] = $plugin;
            $args["pmethod"] = $pmethod;
        }

        $registry = new RouterRegistry_Public();

        if ($registry->hasRoute($method)) {
            try {
                $registry->invoke($method, $args, "");
            } catch (RouteNotFoundException $e) {
                user_error("Route not found: {$method} ({$e->getMessage()})", E_USER_WARNING);
                Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD), 0, Errors::http_status(Errors::E_UNKNOWN_METHOD))->send();
                return;
            } catch (UnauthorizedException $e) {
                user_error("Unauthorized: {$e->getMessage()}", E_USER_WARNING);
                Response::json(Errors::to_array(Errors::E_UNAUTHORIZED), 0, Errors::http_status(Errors::E_UNAUTHORIZED))->send();
                return;
            } catch (ForbiddenException $e) {
                user_error("Forbidden: {$e->getMessage()}", E_USER_WARNING);
                Response::json(Errors::to_array(Errors::E_FORBIDDEN), 0, Errors::http_status(Errors::E_FORBIDDEN))->send();
                return;
            } catch (\Throwable $e) {
                user_error("Router error ({$method}): " . $e->getMessage() .
                    " (" . get_class($e) . ") in " . $e->getFile() . ":" . $e->getLine(), E_USER_WARNING);

                if (getenv('IS_INTEGRATION_TESTING')) {
                    $params = [
                        "location" => $e->getFile() . ":" . $e->getLine(),
                        "exception" => $e->getMessage(),
                        "context" => format_backtrace(debug_backtrace())
                    ];
                } else {
                    $params = null;
                }

                Response::json(Errors::to_array(Errors::E_REQUEST_FAILED, $params), 0, Errors::http_status(Errors::E_REQUEST_FAILED))->send();
                return;
            }
            return;
        } else {
            user_error("Route not found: {$method}", E_USER_WARNING);
            Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD), 0, Errors::http_status(Errors::E_UNKNOWN_METHOD))->send();
            return;
        }
    }
}
