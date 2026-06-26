/**
 * Type definitions for tt-rss user management API responses.
 */

interface UserEditReply {
    /** User data object */
    user: {
        id: number;
        login: string;
        access_level: number;
        email: string;
        full_name: string;
        otp_enabled: boolean;
    };
    /** Access level name lookup */
    access_level_names: Record<number, string>;
}

interface UserDetailsReply {
    /** User login */
    login: string;
    /** Access level number */
    access_level: number;
    /** Registration timestamp */
    created: string;
    /** Last login timestamp */
    last_login: string;
    /** Number of stored articles */
    stored_articles: number;
}
