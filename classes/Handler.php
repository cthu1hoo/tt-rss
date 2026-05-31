<?php
class Handler implements IHandler {
    protected PDO $pdo;
    protected Request $request;

    /** @var array<int|string, mixed> */
    protected array $args;

    /**
     * @param array<int|string, mixed> $args
     */
    function __construct(array $args) {
        $this->pdo = Db::pdo();
        $this->args = $args;
        $this->request = new Request($args);
    }

    /** @deprecated use annotations instead */
    function csrf_ignore(string $method): bool {
        return false;
    }

    function before(string $method): bool {
        return true;
    }

    function after(): bool {
        return true;
    }

    /**
     * @param mixed $p
     */
    public static function _param_to_bool($p): bool {
        $p = clean($p);
        return $p && ($p !== "f" && $p !== "false");
    }

    /**
     * Send a response (JSON for arrays, text for strings).
     *
     * Convenience wrapper around Response::json() / Response::text().
     * Replaces repetitive `print json_encode(...)` and `print "..."` patterns.
     *
     * @param array<int|string, mixed>|string $data
     * @param int $httpStatus HTTP status code (default: 200)
     */
    protected function respond(mixed $data, int $httpStatus = 200): void {
        if (is_array($data)) {
            Response::json($data, httpStatus: $httpStatus)->send();
        } else {
            Response::text($data, $httpStatus)->send();
        }
    }
}
