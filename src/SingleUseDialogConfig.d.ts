// Config object type — base methods are injected at runtime, so optional here.
// Additional properties (dialog-specific methods) are allowed via index signature.
interface SingleUseDialogConfig {
    /** Dialog identifier */
    id?: string;
    /** Dialog title */
    title?: string;
    /** Dialog content (HTML string) */
    content?: string;
    /** Show the dialog (injected at runtime) */
    show?(): void;
    /** Hide the dialog (injected at runtime) */
    hide?(): void;
    /** Validate form fields (injected at runtime) */
    validate?(): boolean;
    /** Get/set dialog properties (injected at runtime) */

    // a simple dialog with one field may also return a primitive type i.e. string
    attr?(name: 'value'): Record<String, number|string|boolean>;

    attr?<T = unknown>(name: string): T;
    attr?<T = unknown>(name: string, value: T): T;
    /** Reference to the dialog's DOM node (injected at runtime) */
    domNode?: Element;
    // Allow arbitrary additional properties (dialog-specific methods/properties)
    [key: string]: unknown;
}

// Constructor type — callable and newable.
// Returns `any` so that JSDoc @type annotations can narrow to specific dialog types
// without triggering assignment errors.
interface SingleUseDialogCtor {
    (config: SingleUseDialogConfig): any;
    new (config: SingleUseDialogConfig): any;
}
