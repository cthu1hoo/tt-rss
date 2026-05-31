<?php
abstract class Router {
    /** @return void */
    abstract function handle_request(mixed $request);
}
