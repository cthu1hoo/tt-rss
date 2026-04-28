<?php
	set_include_path(__DIR__ ."/include" . PATH_SEPARATOR .
		get_include_path());

	require_once "autoload.php";
	require_once "sessions.php";

	Config::sanity_check();

	startup_gettext();

	if (!init_plugins()) return;

	$router = new Router_Public();

	$router->handle_request($_REQUEST);
