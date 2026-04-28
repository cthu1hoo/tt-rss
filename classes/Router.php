<?php
abstract class Router {
	abstract function handle_request(mixed $request);
}
