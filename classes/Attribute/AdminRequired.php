<?php

/**
 * Marks a handler class or a routed handler method as requiring administrative access.
 *
 * RouterRegistry will reject requests where the session user
 * lacks admin access level before invoking the handler method.
 *
 * This implies authentication — unauthenticated users are rejected
 * first, then admin level is checked.
 *
 * @example
 *   #[AdminRequired]
 *   class Pref_Users extends Handler { ... }
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class AdminRequired {}
