// @ts-check

/**
 * Custom DOM prototype extensions — methods injected at runtime.
 * These augment standard browser interfaces with dojo/dijit helper utilities.
 */

interface HTMLElement {
    value: string;
}

interface EventTarget {
    value: string;
}

interface ChildNode {
    offsetTop: any;
    offsetHeight: any;
    id: any;
}

interface Node {
    hide(): void;
    show(): void;
    hasClassName(name: string): boolean;
    addClassName(name: string): void;
    removeClassName(name: string): void;
    toggleClassName(name: string): void;
    setStyle(style: Record<string, string>): void;
    style: any;
    toggle(): void;
    visible(): boolean;
    fadeOut(): void;
    fadeIn(display?: string): void;
    getAttribute(name: string): string | null;
}

interface Array<T> {
    remove(value: T): void;
    uniq(): this;
}

interface String {
    stripTags(): string;
}
