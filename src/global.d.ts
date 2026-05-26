declare var fox: {
	// TODO - this should be made less permissive, maybe different types for different dialogs?
	SingleUseDialog(dialog: any): void
	FeedStoreModel: any
	FeedTree: FeedTree
}

declare var lib: {
	CheckBoxTree: any,
}

declare interface HTMLElement {
	value: string,
}

declare interface EventTarget {
	value: string,
}

declare interface ChildNode {
	offsetTop: any,
	offsetHeight: any,
	id: any,
}

declare interface Node {
	hide: Function,
	show: Function,
	hasClassName: Function,
	addClassName: Function,
	removeClassName: Function,
	toggleClassName: Function,
	setStyle: Function,
	style: any,
	toggle: Function,
	visible: Function,
	fadeOut: Function,
	fadeIn: Function,
	getAttribute: Function,
}

declare interface Array<T> {
	remove: Function,
	uniq: Function,
}

declare interface String {
	stripTags()
}

declare var __csrf_token: string;

declare var __default_light_theme: string;
declare var __default_dark_theme: string;

declare var UtilityApp: {
	init()
}
