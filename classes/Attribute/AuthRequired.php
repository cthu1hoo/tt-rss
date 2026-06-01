<?php

/**
 * Marks a handler class as requiring authentication.
 *
 * RouterRegistry will reject unauthenticated requests (no session UID)
 * before invoking the handler method.
 *
 * @example
 *   #[AuthRequired]
 *   class Pref_Feeds extends Handler { ... }
 */
#[Attribute(Attribute::TARGET_CLASS)]
class AuthRequired {}
