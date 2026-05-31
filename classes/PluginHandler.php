<?php
// this method does its own csrf validation (Plugin->csrf_ignore())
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
                    Response::json(Errors::to_array(Errors::E_UNAUTHORIZED))->send();
                }
            } else {
                user_error("Rejected {$plugin_name}->{$method}(): unknown method.", E_USER_WARNING);
                Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD))->send();
            }
        } else {
            user_error("Rejected {$plugin_name}->{$method}(): unknown plugin.", E_USER_WARNING);
            Response::json(Errors::to_array(Errors::E_UNKNOWN_PLUGIN))->send();
        }
    }
}
