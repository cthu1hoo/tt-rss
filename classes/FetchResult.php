<?php

/**
 * Holds the result of a fetch operation, including error metadata.
 */
class FetchResult {
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly ?string $body,
        public readonly string $error,
        public readonly int $statusCode,
        public readonly string $errorContent,
        public readonly string $contentType,
        public readonly string $lastModified,
        public readonly string $effectiveUrl,
        public readonly string $effectiveIpAddr,
        public readonly array $headers = [],
    ) {}

    public function isSuccess(): bool {
        return $this->body !== null;
    }

    /**
     * Get a single header value as a string. Returns empty string if not present.
     */
    public function getHeader(string $name): string {
        return $this->headers[strtolower($name)] ?? '';
    }
}
