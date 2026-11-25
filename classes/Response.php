<?php
/**
 * Typed response builder for JSON, text, HTML, XML, and redirects.
 *
 * Provides a fluent interface for building HTTP responses, replacing the
 * repetitive print json_encode(...) and header() patterns throughout handlers.
 *
 * Usage:
 *   // JSON success
 *   Response::json(['status' => 'ok', 'data' => $items]);
 *
 *   // JSON error
 *   Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD, ['info' => 'foo->bar']));
 *
 *   // legacy API-style response (status/content wrapping)
 *   Response::api(['data' => $items], Response::STATUS_OK);
 *
 *   // Plain text
 *   Response::text('OK');
 *
 *   // Redirect
 *   Response::redirect('/index.php');
 */
class Response {

    public const STATUS_OK    = 0;
    public const STATUS_ERR   = 1;

    /** @var array<string, string> */
    private array $headers = [];

    /** @var string */
    private string $body = '';

    /** @var int */
    private int $statusCode = 200;

    /** @var bool */
    private bool $sent = false;

    /**
     * Create a JSON response.
     *
     * Simply json_encodes the content with optional flags and HTTP status code.
     * For the legacy API status/content wrapping, use Response::api() instead.
     *
     * @param array<int|string, mixed> $content
     * @param int $options json_encode flags (default: 0)
     * @param int $httpStatus HTTP status code (default: 200)
     * @return self
     */
    public static function json(
        array $content,
        int $options = 0,
        int $httpStatus = 200
    ): self {
        $response = new self();
        $response->headers['Content-Type'] = 'application/json; charset=utf-8';
        $response->statusCode = $httpStatus;
        $response->body = json_encode($content, $options);

        return $response;
    }

    /**
     * Create a plain text response.
     *
     * @param string $text
     * @param int $statusCode HTTP status code (default: 200)
     * @return self
     */
    public static function text(string $text, int $statusCode = 200): self {
        $response = new self();
        $response->headers['Content-Type'] = 'text/plain; charset=utf-8';
        $response->statusCode = $statusCode;
        $response->body = $text;

        return $response;
    }

    /**
     * Create an HTML response.
     *
     * @param string $html
     * @return self
     */
    public static function html(string $html): self {
        $response = new self();
        $response->headers['Content-Type'] = 'text/html; charset=utf-8';
        $response->body = $html;

        return $response;
    }

    /**
     * Create an XML response.
     *
     * @param string $xml
     * @return self
     */
    public static function xml(string $xml): self {
        $response = new self();
        $response->headers['Content-Type'] = 'text/xml; charset=utf-8';
        $response->body = $xml;

        return $response;
    }

    /**
     * Content-Disposition value for an attachment.
     *
     * The bare filename is quoted and stripped of everything that could end the quoted string
     * or the header line (filenames here can carry a user's display name). A filename*
     * parameter carries the same name for clients which understand RFC 6266.
     */
    private static function attachment_disposition(string $fileName): string {
        $safe = preg_replace('/[\x00-\x1F\x7F"\\\\]/', '', $fileName) ?? '';

        $value = "attachment; filename=\"{$safe}\"";

        if (preg_match('/[^\x20-\x7E]/', $safe))
            $value .= "; filename*=UTF-8''" . rawurlencode($safe);

        return $value;
    }

    /**
     * Create an OPML XML response.
     *
     * @param string $xml
     * @return self
     */
    public static function opml(string $xml, ?string $fileName = null): self {
        $response = new self();
        $response->headers['Content-Type'] = 'application/xml+opml';

        if ($fileName) {
            $response->headers['Content-Disposition'] = self::attachment_disposition($fileName);
        }

        $response->body = $xml;

        return $response;
    }

    /**
     * Create a redirect response.
     *
     * @param string $url
     * @param int $statusCode HTTP status code (301 or 302, default: 302)
     * @return self
     */
    public static function redirect(string $url, int $statusCode = 302): self {
        $response = new self();
        $response->headers['Location'] = $url;
        $response->statusCode = $statusCode;

        return $response;
    }

    /**
     * Create a response with a custom Content-Type.
     *
     * @param string $contentType
     * @param string $body
     * @return self
     */
    public static function raw(string $contentType, string $body, ?string $fileName = null): self {
        $response = new self();
        $response->headers['Content-Type'] = $contentType;

        if ($fileName) {
            $response->headers['Content-Disposition'] = self::attachment_disposition($fileName);
        }

        $response->body = $body;

        return $response;
    }

    /**
     * Send the response (output headers and body, then exit).
     *
     * This method will only send once; subsequent calls are no-ops.
     */
    public function send(): void {
        if ($this->sent) {
            return;
        }

        $this->sent = true;

        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }

        if ($this->statusCode !== 200) {
            $statusCodeText = match ($this->statusCode) {
                401 => 'Unauthorized',
                403 => 'Forbidden',
                404 => 'Not Found',
                429 => 'Too Many Requests',
                500 => 'Internal Server Error',
                default => '',
            };

            if ($statusCodeText) {
                header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . " $this->statusCode $statusCodeText", true, $this->statusCode);
            } else {
                header("HTTP/1.1 $this->statusCode", true, $this->statusCode);
            }
        }

        if ($this->body !== '') {
            echo $this->body;
        }
    }

    /**
     * Get the response body as a string (without sending).
     *
     * Useful for testing or when the caller wants to control output.
     *
     * @return string
     */
    public function getContent(): string {
        return $this->body;
    }

    /**
     * Get all response headers.
     *
     * @return array<string, string>
     */
    public function getHeaders(): array {
        return $this->headers;
    }

    /**
     * Get the HTTP status code.
     *
     * @return int
     */
    public function getStatusCode(): int {
        return $this->statusCode;
    }

    /**
     * Check if the response has already been sent.
     *
     * @return bool
     */
    public function isSent(): bool {
        return $this->sent;
    }

    /**
     * Clone the response with modified JSON content.
     *
     * @param array<int|string, mixed> $content
     * @param int $options json_encode flags (default: 0)
     * @param int $httpStatus HTTP status code (default: 200)
     * @return self
     */
    public function withJson(
        array $content,
        int $options = 0,
        int $httpStatus = 200
    ): self {
        $clone = clone $this;
        $clone->headers = ['Content-Type' => 'application/json; charset=utf-8'];
        $clone->statusCode = $httpStatus;
        $clone->body = json_encode($content, $options);

        return $clone;
    }

    /**
     * Create a JSON response with the legacy API status/content wrapping.
     *
     * There is deliberately no seq parameter: nothing in the client or the server tracks a
     * sequence number, the body has always been {'status': ..., 'content': ...}.
     *
     * @param array<int|string, mixed> $content
     * @param int $status self::STATUS_OK or self::STATUS_ERR
     * @param int $options json_encode flags
     * @param int $httpStatus HTTP status code (default: 200)
     * @return self
     *
     * @deprecated used by the legacy (v1) API only
     */
    public static function api(
        array $content,
        int $status = self::STATUS_OK,
        int $options = 0,
        int $httpStatus = 200
    ): self {
        $response = new self();
        $response->headers['Content-Type'] = 'application/json; charset=utf-8';
        $response->statusCode = $httpStatus;

        $response->body = json_encode([
            'status'  => $status,
            'content' => $content,
        ], $options);

        $response->headers['Content-Length'] = (string) strlen($response->body);

        return $response;
    }
}
