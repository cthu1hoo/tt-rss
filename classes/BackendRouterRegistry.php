<?php
/**
 * BackendRouterRegistry registers all backend routes at instantiation time.
 * Routes are registered with class names and method identifiers; handlers
 * are instantiated lazily on invoke().
 *
 * Generated from backend_routes.txt — do not edit manually.
 *
 * Example:
 *     $registry = new BackendRouterRegistry();
 *     $registry->invoke('article/redirect', $articleId);
 */
class BackendRouterRegistry extends RouterRegistry {
    public function __construct() {
        $this->addRoute('article/redirect', Article::class, 'redirect');
        $this->addRoute('article/printArticleTags', Article::class, 'printArticleTags');
        $this->addRoute('article/setScore', Article::class, 'setScore');
        $this->addRoute('article/setArticleTags', Article::class, 'setArticleTags');
        $this->addRoute('article/completeTags', Article::class, 'completeTags');
        $this->addRoute('article/assigntolabel', Article::class, 'assigntolabel');
        $this->addRoute('article/removefromlabel', Article::class, 'removefromlabel');
        $this->addRoute('article/getmetadatabyid', Article::class, 'getmetadatabyid');
        $this->addRoute('feeds/catchupAll', Feeds::class, 'catchupAll');
        $this->addRoute('feeds/view', Feeds::class, 'view');
        $this->addRoute('feeds/subscribeToFeed', Feeds::class, 'subscribeToFeed');
        $this->addRoute('feeds/search', Feeds::class, 'search');
        $this->addRoute('feeds/opensite', Feeds::class, 'opensite');
        $this->addRoute('feeds/updatedebugger', Feeds::class, 'updatedebugger');
        $this->addRoute('feeds/add', Feeds::class, 'add');
        $this->addRoute('opml/export', OPML::class, 'export');
        $this->addRoute('pref_feeds/get_ts_languages', Pref_Feeds::class, 'get_ts_languages');
        $this->addRoute('pref_feeds/renameCat', Pref_Feeds::class, 'renameCat');
        $this->addRoute('pref_feeds/getfeedtree', Pref_Feeds::class, 'getfeedtree');
        $this->addRoute('pref_feeds/catsortreset', Pref_Feeds::class, 'catsortreset');
        $this->addRoute('pref_feeds/feedsortreset', Pref_Feeds::class, 'feedsortreset');
        $this->addRoute('pref_feeds/savefeedorder', Pref_Feeds::class, 'savefeedorder');
        $this->addRoute('pref_feeds/removeIcon', Pref_Feeds::class, 'removeIcon');
        $this->addRoute('pref_feeds/uploadIcon', Pref_Feeds::class, 'uploadIcon');
        $this->addRoute('pref_feeds/editfeed', Pref_Feeds::class, 'editfeed');
        $this->addRoute('pref_feeds/editfeeds', Pref_Feeds::class, 'editfeeds');
        $this->addRoute('pref_feeds/batchEditSave', Pref_Feeds::class, 'batchEditSave');
        $this->addRoute('pref_feeds/editSave', Pref_Feeds::class, 'editSave');
        $this->addRoute('pref_feeds/remove', Pref_Feeds::class, 'remove');
        $this->addRoute('pref_feeds/removeCat', Pref_Feeds::class, 'removeCat');
        $this->addRoute('pref_feeds/addCat', Pref_Feeds::class, 'addCat');
        $this->addRoute('pref_feeds/importOpml', Pref_Feeds::class, 'importOpml');
        $this->addRoute('pref_feeds/index', Pref_Feeds::class, 'index');
        $this->addRoute('pref_feeds/inactiveFeeds', Pref_Feeds::class, 'inactiveFeeds');
        $this->addRoute('pref_feeds/feedsWithErrors', Pref_Feeds::class, 'feedsWithErrors');
        $this->addRoute('pref_feeds/batchSubscribe', Pref_Feeds::class, 'batchSubscribe');
        $this->addRoute('pref_feeds/batchAddFeeds', Pref_Feeds::class, 'batchAddFeeds');
        $this->addRoute('pref_feeds/clearKeys', Pref_Feeds::class, 'clearKeys');
        $this->addRoute('pref_feeds/regenFeedKey', Pref_Feeds::class, 'regenFeedKey');
        $this->addRoute('pref_feeds/getSharedURL', Pref_Feeds::class, 'getSharedURL');
        $this->addRoute('pref_filters/filtersortreset', Pref_Filters::class, 'filtersortreset');
        $this->addRoute('pref_filters/savefilterorder', Pref_Filters::class, 'savefilterorder');
        $this->addRoute('pref_filters/testFilterDo', Pref_Filters::class, 'testFilterDo');
        $this->addRoute('pref_filters/getfiltertree', Pref_Filters::class, 'getfiltertree');
        $this->addRoute('pref_filters/edit', Pref_Filters::class, 'edit');
        $this->addRoute('pref_filters/printRuleName', Pref_Filters::class, 'printRuleName');
        $this->addRoute('pref_filters/printActionName', Pref_Filters::class, 'printActionName');
        $this->addRoute('pref_filters/editSave', Pref_Filters::class, 'editSave');
        $this->addRoute('pref_filters/remove', Pref_Filters::class, 'remove');
        $this->addRoute('pref_filters/clone', Pref_Filters::class, 'clone');
        $this->addRoute('pref_filters/index', Pref_Filters::class, 'index');
        $this->addRoute('pref_filters/editrule', Pref_Filters::class, 'editrule');
        $this->addRoute('pref_filters/join', Pref_Filters::class, 'join');
        $this->addRoute('pref_labels/edit', Pref_Labels::class, 'edit');
        $this->addRoute('pref_labels/getlabeltree', Pref_Labels::class, 'getlabeltree');
        $this->addRoute('pref_labels/colorset', Pref_Labels::class, 'colorset');
        $this->addRoute('pref_labels/colorreset', Pref_Labels::class, 'colorreset');
        $this->addRoute('pref_labels/save', Pref_Labels::class, 'save');
        $this->addRoute('pref_labels/remove', Pref_Labels::class, 'remove');
        $this->addRoute('pref_labels/add', Pref_Labels::class, 'add');
        $this->addRoute('pref_labels/index', Pref_Labels::class, 'index');
        $this->addRoute('pref_prefs/changepassword', Pref_Prefs::class, 'changepassword');
        $this->addRoute('pref_prefs/saveconfig', Pref_Prefs::class, 'saveconfig');
        $this->addRoute('pref_prefs/changePersonalData', Pref_Prefs::class, 'changePersonalData');
        $this->addRoute('pref_prefs/resetconfig', Pref_Prefs::class, 'resetconfig');
        $this->addRoute('pref_prefs/index_auth', Pref_Prefs::class, 'index_auth');
        $this->addRoute('pref_prefs/getPluginsList', Pref_Prefs::class, 'getPluginsList');
        $this->addRoute('pref_prefs/index_plugins', Pref_Prefs::class, 'index_plugins');
        $this->addRoute('pref_prefs/index', Pref_Prefs::class, 'index');
        $this->addRoute('pref_prefs/otpenable', Pref_Prefs::class, 'otpenable');
        $this->addRoute('pref_prefs/otpdisable', Pref_Prefs::class, 'otpdisable');
        $this->addRoute('pref_prefs/setplugins', Pref_Prefs::class, 'setplugins');
        $this->addRoute('pref_prefs/clearplugindata', Pref_Prefs::class, 'clearplugindata');
        $this->addRoute('pref_prefs/customizeCSS', Pref_Prefs::class, 'customizeCSS');
        $this->addRoute('pref_prefs/activateprofile', Pref_Prefs::class, 'activateprofile');
        $this->addRoute('pref_prefs/cloneprofile', Pref_Prefs::class, 'cloneprofile');
        $this->addRoute('pref_prefs/remprofiles', Pref_Prefs::class, 'remprofiles');
        $this->addRoute('pref_prefs/addprofile', Pref_Prefs::class, 'addprofile');
        $this->addRoute('pref_prefs/saveprofile', Pref_Prefs::class, 'saveprofile');
        $this->addRoute('pref_prefs/getProfiles', Pref_Prefs::class, 'getProfiles');
        $this->addRoute('pref_prefs/deleteAppPasswords', Pref_Prefs::class, 'deleteAppPasswords');
        $this->addRoute('pref_prefs/generateAppPassword', Pref_Prefs::class, 'generateAppPassword');
        $this->addRoute('pref_system/clearLog', Pref_System::class, 'clearLog');
        $this->addRoute('pref_system/sendTestEmail', Pref_System::class, 'sendTestEmail');
        $this->addRoute('pref_system/getscheduledtasks', Pref_System::class, 'getscheduledtasks');
        $this->addRoute('pref_system/getphpinfo', Pref_System::class, 'getphpinfo');
        $this->addRoute('pref_system/index', Pref_System::class, 'index');
        $this->addRoute('pref_users/edit', Pref_Users::class, 'edit');
        $this->addRoute('pref_users/userdetails', Pref_Users::class, 'userdetails');
        $this->addRoute('pref_users/editSave', Pref_Users::class, 'editSave');
        $this->addRoute('pref_users/remove', Pref_Users::class, 'remove');
        $this->addRoute('pref_users/add', Pref_Users::class, 'add');
        $this->addRoute('pref_users/resetPass', Pref_Users::class, 'resetPass');
        $this->addRoute('pref_users/index', Pref_Users::class, 'index');
        $this->addRoute('rpc/togglepref', RPC::class, 'togglepref');
        $this->addRoute('rpc/setpref', RPC::class, 'setpref');
        $this->addRoute('rpc/mark', RPC::class, 'mark');
        $this->addRoute('rpc/delete', RPC::class, 'delete');
        $this->addRoute('rpc/publ', RPC::class, 'publ');
        $this->addRoute('rpc/getRuntimeInfo', RPC::class, 'getRuntimeInfo');
        $this->addRoute('rpc/getAllCounters', RPC::class, 'getAllCounters');
        $this->addRoute('rpc/catchupSelected', RPC::class, 'catchupSelected');
        $this->addRoute('rpc/markSelected', RPC::class, 'markSelected');
        $this->addRoute('rpc/publishSelected', RPC::class, 'publishSelected');
        $this->addRoute('rpc/sanityCheck', RPC::class, 'sanityCheck');
        $this->addRoute('rpc/catchupFeed', RPC::class, 'catchupFeed');
        $this->addRoute('rpc/setWidescreen', RPC::class, 'setWidescreen');
        $this->addRoute('rpc/log', RPC::class, 'log');
        $this->addRoute('rpc/get_hotkeys_info', RPC::class, 'get_hotkeys_info');
        $this->addRoute('rpc/get_hotkeys_map', RPC::class, 'get_hotkeys_map');
        $this->addRoute('rpc/hotkeyHelp', RPC::class, 'hotkeyHelp');
    }
}
