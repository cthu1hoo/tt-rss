<?php
/**
 * Typed exceptions for RouterRegistry operations.
 *
 * Each exception carries an HTTP status code so that Router subclasses
 * can map them to proper HTTP responses without guessing.
 */

/**
 * Thrown when a requested route is not registered.
 * Maps to HTTP 404 Not Found.
 */
class RouteNotFoundException extends \RuntimeException {
    public function __construct(string $message = "Route not found", ?\Throwable $previous = null) {
        parent::__construct($message, 404, $previous);
    }
}

/**
 * Thrown when the request lacks valid authentication (e.g. invalid CSRF token).
 * Maps to HTTP 401 Unauthorized.
 */
class UnauthorizedException extends \RuntimeException {
    public function __construct(string $message = "Unauthorized", ?\Throwable $previous = null) {
        parent::__construct($message, 401, $previous);
    }
}

/**
 * Thrown when authentication/authorization fails (auth attributes or other checks).
 * Maps to HTTP 403 Forbidden.
 */
class ForbiddenException extends \RuntimeException {
    public function __construct(string $message = "Forbidden", ?\Throwable $previous = null) {
        parent::__construct($message, 403, $previous);
    }
}

/**
 * Thrown when the request body or parameters are malformed.
 * Maps to HTTP 400 Bad Request.
 */
class BadRequestException extends \RuntimeException {
    public function __construct(string $message = "Bad request", ?\Throwable $previous = null) {
        parent::__construct($message, 400, $previous);
    }
}
