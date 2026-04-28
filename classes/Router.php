<?php
class Router {

	/** @return void */
	function handle_request(mixed $request) {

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
				print Errors::to_json(Errors::E_UNAUTHORIZED);

				return;
			}

			if ($override) {
				$handler = $override;
			} else {
				$reflection = new ReflectionClass($op);
				$handler = $reflection->newInstanceWithoutConstructor();
			}

			if (implements_interface($handler, 'IHandler')) {

				$handler->__construct($request);

				if (validate_csrf($csrf_token) || $handler->csrf_ignore($method)) {

					$before = $handler->before($method);

					if ($before) {
						if ($method && method_exists($handler, $method)) {
							$reflection = new ReflectionMethod($handler, $method);

							if ($reflection->getNumberOfRequiredParameters() == 0) {
								$handler->$method();
							} else {
								user_error("Refusing to invoke method $method of handler $op which has required parameters.", E_USER_WARNING);
								header("Content-Type: application/json");

								print Errors::to_json(Errors::E_UNAUTHORIZED);
							}
						} else {
							if (method_exists($handler, "catchall")) {
								$handler->catchall($method);
							} else {
								header("Content-Type: application/json");

								print Errors::to_json(Errors::E_UNKNOWN_METHOD, ["info" => get_class($handler) . "->$method"]);
							}
						}

						$handler->after();
						return;
					} else {
						header("Content-Type: application/json");
						print Errors::to_json(Errors::E_UNAUTHORIZED);

						return;
					}
				} else {
					user_error("Refusing to invoke method $method of handler $op with invalid CSRF token.", E_USER_WARNING);
					header("Content-Type: application/json");
					print Errors::to_json(Errors::E_UNAUTHORIZED);

					return;
				}
			}
		}

		header("Content-Type: application/json");
		print Errors::to_json(Errors::E_UNKNOWN_METHOD, [ "info" => (isset($handler) ? get_class($handler) : "UNKNOWN:".$op) . "->$method"]);

		return;
	}
}
