<?php
    error_reporting(E_ERROR | E_PARSE);

    set_include_path(__DIR__ . PATH_SEPARATOR .
        dirname(__DIR__) . PATH_SEPARATOR .
        dirname(__DIR__) . "/include" . PATH_SEPARATOR .
        get_include_path());

    chdir("..");

    define('NO_SESSION_AUTOSTART', true);

    require_once "autoload.php";
    require_once "sessions.php";

    // Block requests explicitly initiated by a web browser environment
    // TODO should return meaningful status (401)
    if (isset($_SERVER['HTTP_SEC_FETCH_MODE'])) {
        Response::api(array("error" => API::E_ACCESS_DENIED), API::STATUS_ERR, -1)->send();
        return;
    }

    // Block requests with invalid content-type
    // TODO should return meaningful status (415 Unsupported Media Type)
    if (!in_array($_SERVER['CONTENT_TYPE'] ?? '', ['text/json', 'application/json'])) {
        Response::api(array("error" => API::E_INCORRECT_USAGE), API::STATUS_ERR, -1)->send();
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
        } catch (\Throwable $e) {
            Response::api(array("error" => API::E_INCORRECT_USAGE), API::STATUS_ERR, -1)->send();
        }
    }
