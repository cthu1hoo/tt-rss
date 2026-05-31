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

        /* Public calls compatibility shim */

        $public_calls = array("rss", "getUnread", "getProfiles", "share");

        if (array_search($op, $public_calls) !== false) {
            header("Location: public.php?" . $_SERVER['QUERY_STRING']);
            return;
        }

        $csrf_token = $_POST['csrf_token'] ?? "";

        $op = (string)clean($op);
        $method = (string)clean($method);

        $override = PluginHost::getInstance()->lookup_handler($op, $method);

        if (class_exists($op) || $override) {

            if (str_starts_with($method, "_")) {
                user_error("Refusing to invoke method $method of handler $op which starts with underscore.", E_USER_WARNING);
                header("Content-Type: application/json");
                Response::json(Errors::to_array(Errors::E_UNAUTHORIZED))->send();

                return;
            }

            if ($override) {
                $handler = $override;
            } else {
                $reflection = new ReflectionClass($op);
                $handler = $reflection->newInstanceWithoutConstructor();
            }

            if (implements_interface($handler, 'IHandler')) {

                /** @var Handler $handler */
                $handler->__construct($request);

                // Check CSRF exemption: class attribute > method attribute > legacy csrf_ignore()
                $csrf_exempt = false;
                $handlerClass = new ReflectionClass($handler);
                if ($handlerClass->getAttributes(CsrfIgnored::class)) {
                    $csrf_exempt = true;
                } else {
                    try {
                        $methodReflection = new ReflectionMethod($handler, $method);
                        $csrf_exempt = (bool) $methodReflection->getAttributes(CsrfIgnored::class);
                    } catch (ReflectionException) {
                        // Method not found on handler — will be caught later
                    }
                }
                if (!$csrf_exempt) {
                    $csrf_exempt = $handler->csrf_ignore($method);
                }

                if (validate_csrf($csrf_token) || $csrf_exempt) {

                    $before = $handler->before($method);

                    if ($before) {
                        if ($method && method_exists($handler, $method)) {
                            $reflection = new ReflectionMethod($handler, $method);

                            if ($reflection->getNumberOfRequiredParameters() == 0) {
                                $handler->$method();
                            } else {
                                user_error("Refusing to invoke method $method of handler $op which has required parameters.", E_USER_WARNING);
                                header("Content-Type: application/json");

                                Response::json(Errors::to_array(Errors::E_UNAUTHORIZED))->send();
                            }
                        } else {
                            if (method_exists($handler, "catchall")) {
                                $handler->catchall($method);
                            } else {
                                header("Content-Type: application/json");

                                Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD, ["info" => get_class($handler) . "->$method"]))->send();
                            }
                        }

                        $handler->after();
                        return;
                    } else {
                        header("Content-Type: application/json");
                        Response::json(Errors::to_array(Errors::E_UNAUTHORIZED))->send();

                        return;
                    }
                } else {
                    user_error("Refusing to invoke method $method of handler $op with invalid CSRF token.", E_USER_WARNING);
                    header("Content-Type: application/json");
                    Response::json(Errors::to_array(Errors::E_UNAUTHORIZED))->send();

                    return;
                }
            }
        }

        header("Content-Type: application/json");
        Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD, ["info" => (isset($handler) ? get_class($handler) : "UNKNOWN:".$op) . "->$method"]))->send();

        return;
    }
}
