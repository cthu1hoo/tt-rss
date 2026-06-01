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
                header("Content-Type: application/json");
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

        if (!$method)
            $method = 'index';
        else
            $method = strtolower($method);

        $op = (string)clean($op);
        $method = (string)clean($method);

        $registry = new RouterRegistry_Backend();

        // we only accept it from POST for security
        $csrf_token = $_POST['csrf_token'] ?? "";

        if ($registry->hasRoute("{$op}/{$method}")) {
            try {
                $registry->invoke("{$op}/{$method}", $request, $csrf_token);
            } catch (\Throwable $e) {
                // TODO return something more descriptive/fitting here
                Response::json(Errors::to_array(Errors::E_INVALID_REQUEST))->send();
            }
            return;
        } else {
            header("Content-Type: application/json");
            Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD, ["info" => (isset($handler) ? get_class($handler) : "UNKNOWN:".$op) . "->$method"]))->send();
        }
    }
}
