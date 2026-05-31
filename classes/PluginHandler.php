<?php
/**
 * TODO: PluginHandler exposes all plugin methods without CSRF validation.
 * This is inherited from the legacy csrf_ignore() returning true for all methods.
 * Need to investigate whether per-plugin CSRF control is needed — some plugins
 * may perform write operations that should require CSRF tokens.
 */
#[\CsrfIgnored]
class PluginHandler extends Handler_Protected {

    function catchall(string $method): void {
        $plugin_name = $this->request->getString('plugin');
        $plugin = PluginHost::getInstance()->get_plugin($plugin_name);
        $csrf_token = ($_POST["csrf_token"] ?? "");

        if ($plugin) {
            if (method_exists($plugin, $method)) {
                if (validate_csrf($csrf_token) || $plugin->csrf_ignore($method)) {
                    $plugin->$method();
                } else {
                    user_error("Rejected {$plugin_name}->{$method}(): invalid CSRF token.", E_USER_WARNING);
                    $this->respond(Errors::to_array(Errors::E_UNAUTHORIZED));
                }
            } else {
                user_error("Rejected {$plugin_name}->{$method}(): unknown method.", E_USER_WARNING);
                $this->respond(Errors::to_array(Errors::E_UNKNOWN_METHOD));
            }
        } else {
            user_error("Rejected {$plugin_name}->{$method}(): unknown plugin.", E_USER_WARNING);
            $this->respond(Errors::to_array(Errors::E_UNKNOWN_PLUGIN));
        }
    }
}
