// ====================================================================
// Filters.js dialogs
// ====================================================================

/** Filter edit dialog (main filter editor) */

type AllowedFilterActions = 4 | 6 | 7 | 9 | 10;

interface FilterEditDialog extends SingleUseDialogBase {
    ACTION_TAG: 4;
    ACTION_SCORE: 6;
    ACTION_LABEL: 7;
    ACTION_PLUGIN: 9;
    ACTION_REMOVE_TAG: 10;
    PARAM_ACTIONS: AllowedFilterActions[];
    filter_info: FilterInfo;

    test(): void;
    insertRule(parentNode: Node, replaceNode: Node | null): void;
    insertAction(parentNode: Node, replaceNode: Node | null): void;
    editRule(replaceNode: Node | null, ruleStr?: string): void;
    editAction(replaceNode: Node | null, actionStr?: string): void;
    selectRules(select: boolean): void;
    selectActions(select: boolean): void;
    onRuleClicked(elem: Element): void;
    onActionClicked(elem: Element): void;
    removeFilter(): void;
    addAction(): void;
    addRule(): void;
    deleteAction(): void;
    deleteRule(): void;
}

/** Filter test dialog (shows test results) */
interface FilterTestDialog extends SingleUseDialogBase {
    results: number;
    limit: number;
    max_offset: number;
    getTestResults(params: Record<'method'|'offset'|'limit', string|number>, offset: number): void;
}

/** Filter rule edit dialog */
interface FilterRuleEditDialog extends SingleUseDialogBase {

}

/** Filter action edit dialog */
interface FilterActionEditDialog extends SingleUseDialogBase {
    select_labels(name: string, value: string, labels: Label[], attributes?: Record<string, string>, id?: string): string;
    toggleParam(sender: unknown): void;

}
