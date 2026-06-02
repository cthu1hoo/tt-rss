<?php

/**
 * Marks an APIv2 handler method as publicly accessible (no authentication required).
 *
 * When an APIv2 endpoint is annotated with #[PublicAPI], the catchall() router
 * will skip the session check and allow unauthenticated access.
 *
 * @example
 *   #[PublicAPI]
 *   private function authLogin(): void { ... }
 *
 * @see APIv2::catchall()
 */
#[Attribute(Attribute::TARGET_METHOD)]
class PublicAPI {}
