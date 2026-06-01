<?php

/**
 * Marks a plugin method as publicly accessible via Handler_Public::pluginhandler().
 *
 * When a plugin method is annotated with #[PublicMethod], it can be invoked
 * through the public plugin handler endpoint (public.php?plugin=...&pmethod=...).
 *
 * Methods without this attribute are considered private and will return a 401
 * when accessed through the public handler.
 *
 * @example
 *   #[PublicMethod]
 *   public function myPublicEndpoint() { ... }
 *
 * @see Handler_Public::pluginhandler()
 */
#[Attribute(Attribute::TARGET_METHOD)]
class PublicMethod {}
