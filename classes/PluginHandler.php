<?php
#[\AuthRequired]
class PluginHandler extends Handler {

    function catchall(string $method): void {
        $plugin_name = $this->request->getString('plugin');
        $plugin = PluginHost::getInstance()->get_plugin($plugin_name);

        if ($plugin) {
            if (method_exists($plugin, $method)) {
                $plugin->$method();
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
