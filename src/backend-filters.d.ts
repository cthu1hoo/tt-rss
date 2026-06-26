/**
 * Type definitions for tt-rss filter management API responses.
 *
 * Depends on: `Label` from backend-api.d.ts, `SingleUseDialogBase` (CommonDialogs.d.ts).
 */

// ---- Pref_Filters::testFilterDo ----

/** A single article matched during filter testing */
interface TestFilterItem {
    /** Article title */
    title: string;
    /** Feed title */
    feed_title: string;
    /** Date string (truncated) */
    date: string;
    /** Highlighted content preview */
    content_preview: string;
    /** Human-readable matched rule descriptions */
    rules: string[];
}

/** Response from Pref_Filters::testFilterDo */
interface TestFilterResponse {
    /** Number of articles before filtering */
    pre_filtering_count: number;
    /** Articles that matched the filter rules */
    items: TestFilterItem[];
}

// ---- Pref_Filters API ----

/** Response from Pref_Filters::editrule */
interface EditRuleResponse {
    /** HTML for the feed/category multi-select dropdown */
    multiselect: string;
}

/** A single filter rule */
interface FilterRule {
    /** Regular expression pattern */
    reg_exp: string;
    /** Filter type code (1=Title, 2=Content, 3=Title or Content, 4=Link, 6=Author, 7=Article Tags, etc.) */
    filter_type: number;
    /** Array of feed/category IDs the rule applies to */
    feed_id: string[];
    /** Human-readable rule description (HTML) */
    name: string;
}

/** A single filter action */
interface FilterAction {
    /** Action type code (1=Delete, 2=Mark as read, 3=Set starred, 4=Assign tags, 5=Publish, 6=Modify score, 7=Assign label, 8=Do nothing, 9=Invoke plugin, 10=Ignore tags, etc.) */
    action_id: number;
    /** Action parameter value */
    action_param: string;
    /** Human-readable parameter label */
    action_param_label: string;
    /** Human-readable action description (HTML) */
    name: string;
}

/** Filter metadata returned by Pref_Filters::edit */
interface FilterInfo {
    /** Filter ID */
    id: number;
    /** Whether the filter is enabled */
    enabled: boolean;
    /** Whether to match any rule (vs. all rules) */
    match_any_rule: boolean;
    /** Whether to invert matching */
    inverse: boolean;
    /** Filter title */
    title: string;
    /** Array of filter rules */
    rules: FilterRule[];
    /** Array of filter actions */
    actions: FilterAction[];
    /** Filter type lookup: { [code]: label } */
    filter_types: Record<string, string>;
    /** Action type lookup: { [code]: label } */
    action_types: Record<string, string>;
    /** Plugin actions: { "className:action": "className: description" } */
    plugin_actions: Record<string, string>;
    /** Available labels for assign-label action */
    labels: Label[];
}
