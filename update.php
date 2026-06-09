#!/usr/bin/env php
<?php
    set_include_path(__DIR__ ."/include" . PATH_SEPARATOR .
        get_include_path());

    if (php_sapi_name() != "cli") {
        header("Content-type: text/plain");
        printf("Please run this script using PHP CLI executable (you're using PHP SAPI: %s, PHP_EXECUTABLE is set to '%s')\n",
            php_sapi_name(), Config::get(Config::PHP_EXECUTABLE));
        exit(1);
    }

    define('DISABLE_SESSIONS', true);

    chdir(__DIR__);

    require_once "autoload.php";
    require_once 'errorhandler.php';

    $cli = new CLI();

    // @phpstan-ignore-next-line
    $cli->handle_request($argv);
