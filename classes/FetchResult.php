<?php

/**
 * Holds the result of a fetch operation, including error metadata.
 */
class FetchResult {
    public function __construct(
        public readonly ?string $body,
        public readonly string $error,
        public readonly int $statusCode,
        public readonly string $errorContent,
        public readonly string $contentType,
        public readonly string $lastModified,
        public readonly string $effectiveUrl,
        public readonly string $effectiveIpAddr,
    ) {}

    public function isSuccess(): bool {
        return $this->body !== null;
    }
}
