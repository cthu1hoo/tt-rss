<?php

/**
 * Marks a plugin method as a TT-RSS API endpoint.
 *
 * PluginHost auto-discovers methods annotated with #[ApiMethod] during
 * plugin registration and registers them as API endpoints. The method
 * is invoked via API::index($method) and must return
 * array{int, array<string, mixed>} — [status code, content].
 *
 * Only system plugins (about()[3] === true) may register API methods.
 *
 * @example
 *   #[ApiMethod]
 *   public function myCustomEndpoint(): array {
 *       return [API::STATUS_OK, ['result' => 'success']];
 *   }
 *
 * @see PluginHost::register_api_methods()
 * @see API::index()
 */
#[Attribute(Attribute::TARGET_METHOD)]
class ApiMethod {}
