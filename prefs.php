<?php
    set_include_path(__DIR__ . "/include" . PATH_SEPARATOR . get_include_path());

    require_once "autoload.php";

    $router = new Router_Prefs();

    $router->handle_request($_REQUEST);
