<?php
class Router_API extends Router {
    function handle_request(mixed $request) : void {

        // Block requests explicitly initiated by a web browser environment
        if (isset($_SERVER['HTTP_SEC_FETCH_MODE'])) {
            Response::api(array("error" => API::E_ACCESS_DENIED), API::STATUS_ERR, -1)
                ->send();
            http_response_code(401);
            return;
        }

        // we need to deal with stuff like ;charset=utf-8
        $contentType = strtolower(explode(";", $_SERVER['CONTENT_TYPE'] ?? '')[0]);

        // Block requests with invalid content-type
        if (!in_array($contentType, ['text/json', 'application/json'])) {
            Response::api(array("error" => API::E_INCORRECT_USAGE), API::STATUS_ERR, -1)
                ->send();
            http_response_code(415);
            return;
        }

        ini_set('session.use_cookies', "0");
        ini_set("session.gc_maxlifetime", "86400");

        ob_start();

        $args = json_decode((string)file_get_contents("php://input"), true) ?? $_REQUEST;

        if (!empty($args["sid"])) {
            session_id($args["sid"]);
            session_start();
        }

        startup_gettext();

        if (!init_plugins()) return;

        if (!empty($_SESSION["uid"])) {
            if (!Sessions::validate_session()) {
                Response::api(array("error" => API::E_NOT_LOGGED_IN), API::STATUS_ERR, -1)->send();
                return;
            }

            UserHelper::load_user_plugins($_SESSION["uid"]);
        }

        $method = strtolower($args["op"] ?? "");

        $registry = new RouterRegistry_API();

        if ($registry->hasRoute($method)) {
            try {
                $registry->invoke($method, $args, "");
            } catch (RouteNotFoundException $e) {
                user_error("API route not found: {$method} ({$e->getMessage()})", E_USER_WARNING);
                Response::api(array("error" => API::E_UNKNOWN_METHOD), API::STATUS_ERR)
                    ->send();
                http_response_code(404);
                return;
            } catch (UnauthorizedException $e) {
                user_error("API unauthorized: {$e->getMessage()}", E_USER_WARNING);
                Response::api(array("error" => API::E_NOT_LOGGED_IN), API::STATUS_ERR)
                    ->send();
                http_response_code(401);
                return;
            } catch (ForbiddenException $e) {
                user_error("API forbidden: {$e->getMessage()}", E_USER_WARNING);
                Response::api(array("error" => API::E_ACCESS_DENIED), API::STATUS_ERR)
                    ->send();
                http_response_code(403);
                return;
            } catch (\Throwable $e) {
                // Unexpected handler error — log for debugging
                error_log("API error ({$method}): " . $e->getMessage() .
                    " (" . get_class($e) . ") in " . $e->getFile() . ":" . $e->getLine());
                Response::api(array("error" => API::E_INCORRECT_USAGE), API::STATUS_ERR)
                    ->send();
                http_response_code(500);
                return;
            }
            return;
        } else {
            user_error("API route not found: {$method}", E_USER_WARNING);
            Response::api(array("error" => API::E_UNKNOWN_METHOD), API::STATUS_ERR)
                ->send();
            http_response_code(404);
            return;
        }

    }
}
