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
        $httpMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $requestStarted = microtime(true);

        if ($registry->hasRoute($method)) {
            try {
                $registry->invoke($method, $args, "");
            } catch (RouteNotFoundException $e) {
                user_error("Route not found ({$method}): ({$e->getMessage()})", E_USER_WARNING);
                Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD), 0, Errors::http_status(Errors::E_UNKNOWN_METHOD))->send();
                return;
            } catch (UnauthorizedException $e) {
                user_error("Unauthorized ({$method}): {$e->getMessage()}", E_USER_WARNING);
                Response::json(Errors::to_array(Errors::E_UNAUTHORIZED), 0, Errors::http_status(Errors::E_UNAUTHORIZED))->send();
                return;
            } catch (ForbiddenException $e) {
                user_error("Forbidden ({$method}): {$e->getMessage()}", E_USER_WARNING);
                Response::json(Errors::to_array(Errors::E_FORBIDDEN), 0, Errors::http_status(Errors::E_FORBIDDEN))->send();
                return;
            } catch (\Throwable $e) {
                user_error("Router error ({$method}): " . $e->getMessage() .
                    " (" . get_class($e) . ") in " . $e->getFile() . ":" . $e->getLine(), E_USER_WARNING);

                Response::json(Errors::to_array(Errors::E_REQUEST_FAILED), 0, Errors::http_status(Errors::E_REQUEST_FAILED))->send();
                return;
            } finally {
                $this->record_metrics($httpMethod, $method, http_response_code(), $requestStarted);
            }
        } else {
            user_error("Route not found: {$method}", E_USER_WARNING);
            Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD), 0, Errors::http_status(Errors::E_UNKNOWN_METHOD))->send();
            $this->record_metrics($httpMethod, $method, http_response_code(), $requestStarted);
        }
    }
}
