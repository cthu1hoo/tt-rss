<?php
class Hotkeys_Swap_JK extends Plugin {

    function about() {
        return array(null,
            "Swap j and k hotkeys (legacy behavior)",
            "fox");
    }

    function init($host) {
        $host->add_hook($host::HOOK_HOTKEY_MAP, $this);
    }

    function hook_hotkey_map($hotkeys) {

        $hotkeys["k"] = "next_feed";
        $hotkeys["K"] = "next_unread_feed";
        $hotkeys["j"] = "prev_feed";
        $hotkeys["J"] = "prev_unread_feed";

        return $hotkeys;
    }

    function api_version() {
        return 2;
    }

}
