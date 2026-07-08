/**
 * Type definitions for tt-rss plugin management API responses.
 */

interface PluginInfo {
    /** Plugin name (machine-readable) */
    name: string;
    /** Whether the plugin is installed locally */
    is_local: boolean;
    /** Whether the plugin is system-enabled (globally) */
    system_enabled: boolean;
    /** Whether the plugin is user-enabled */
    user_enabled: boolean;
    /** Whether the plugin stores data */
    has_data: boolean;
    /** Whether the plugin is a core system plugin */
    is_system: boolean;
    /** Plugin version string */
    version: string;
    /** Plugin author */
    author: string;
    /** Plugin description */
    description: string;
    /** URL for more information */
    more_info: string;
}

interface PluginsListReply {
    /** Array of available plugins */
    plugins: PluginInfo[];
    /** Whether the current user is an admin */
    is_admin: boolean;
}
