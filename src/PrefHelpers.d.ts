// ====================================================================
// PrefHelpers.js dialogs
// ====================================================================

/** Profile edit / management dialog */
interface ProfileEditDialog extends SingleUseDialogBase {
    getSelectedProfiles(): string[];
    cloneSelected(): void;
    removeSelected(): void;
    addProfile(): void;
    refresh(): void;
}

/** Customize stylesheet dialog */
interface CustomizeCSSDialog extends SingleUseDialogBase {
    apply(): void;
}
