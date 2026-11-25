<?php

/**
 * Marks a handler class or a routed handler method as requiring authentication.
 *
 * RouterRegistry will reject unauthenticated requests (no session UID)
 * before invoking the handler method.
 *
 * @example
 *   #[AuthRequired]
 *   class Pref_Feeds extends Handler { ... }
 *
 *   class Some_Handler extends Handler {
 *       #[AuthRequired]
 *       public function secret() { ... }
 *   }
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class AuthRequired {}
