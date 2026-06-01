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

    $router = new Router_API();

    $router->handle_request($_REQUEST);
