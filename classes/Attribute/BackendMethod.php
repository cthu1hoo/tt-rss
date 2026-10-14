<?php

/**
 * Marks a plugin method as callable through the authenticated backend plugin route.
 *
 * A method annotated with #[BackendMethod] can be invoked through
 * backend.php?op=PluginHandler&plugin=<plugin>&method=<method>
 * (classes/PluginHandler::catchall()), the URL produced by
 * PluginHost::get_method_url() and Controls\pluginhandler_tags().
 *
 * Every other public plugin method — hook_*, lifecycle methods such as
 * init()/about()/api_version(), PluginHost helpers inherited by every plugin,
 * and internal helpers — is rejected with 401 on that route. The route itself
 * is additionally gated by #[AuthRequired] (session) and CSRF validation in
 * RouterRegistry::invoke(), so this attribute is a route allowlist, not a
 * privilege boundary: any plugin (system or user-loaded) may declare its own
 * backend methods.
 *
 * For unauthenticated endpoints use #[PublicMethod] instead (public.php).
 *
 * @example
 *   #[BackendMethod]
 *   public function shareDialog(): void { ... }
 *
 * @see \PluginHandler::catchall()
 * @see \PluginHost::get_method_url()
 * @see \Controls\pluginhandler_tags()
 */
#[Attribute(Attribute::TARGET_METHOD)]
class BackendMethod {}
