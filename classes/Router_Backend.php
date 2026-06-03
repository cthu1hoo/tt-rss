<?php
class Router_Backend extends Router {

    function handle_request(mixed $request) : void {

        require_once "sessions.php";

        startup_gettext();

        if (!init_plugins()) {
            return;
        }

        header("Content-Type: application/json; charset=utf-8");

        if (Config::get(Config::SINGLE_USER_MODE)) {
            UserHelper::authenticate("admin", null);
        }

        if (!empty($_SESSION["uid"])) {
            if (!Sessions::validate_session()) {
                Response::json(Errors::to_array(Errors::E_UNAUTHORIZED))->send();
                return;
            }
            UserHelper::load_user_plugins($_SESSION["uid"]);
        }

        if (Config::is_migration_needed()) {
            Response::json(Errors::to_array(Errors::E_SCHEMA_MISMATCH))->send();

            return;
        }

        $op = $request['op'] ?? '';
        $method = !empty($request['subop']) ?
            $request['subop'] :
            $request["method"] ?? false;

        $op = (string)clean($op);
        $method = (string)clean($method);

        $registry = new RouterRegistry_Backend();

        // we only accept it from POST for security
        $csrf_token = (new Request())->fromPost()->getString('csrf_token');

        if ($registry->hasRoute("{$op}/{$method}")) {
            try {
                $registry->invoke("{$op}/{$method}", $request, $csrf_token);
            } catch (RouteNotFoundException $e) {
                user_error("Route not found: {$op}/{$method} ({$e->getMessage()})", E_USER_WARNING);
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
                user_error("Router error ({$op}/{$method}): " . $e->getMessage() .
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
            user_error("Route not found: {$op}/{$method}", E_USER_WARNING);
            Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD), 0, Errors::http_status(Errors::E_UNKNOWN_METHOD))->send();
            return;
        }
    }
}
