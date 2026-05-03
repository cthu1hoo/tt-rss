declare var dojo: {
	create: Function,
	objectToQuery: Function,
	queryToObject: Function,
	connect: Function,
	disconnect: Function,
	formToJson: Function,
	formToObject: Function,
	formToQuery: Function,
	parser: {
		parse: Function,
	}
	xhrPost: Function,
	toJson: Function,
	query: Function,
	destroy: Function,
	doc: Document,
	data: {
		ItemFileReadStore: any,
		ItemFileWriteStore: any,
	}
}

declare var dijit: {
	byId: Function,
	getEnclosingWidget: Function,
	Dialog: any,
	PopupMenuItem,
	Menu: any,
	MenuItem: any,
	MenuSeparator: any,
	Toolbar: any,
	Tree: any,
	_TreeNode: any,
	tree: any,
	byNode: any,
}

declare var fox: {
	SingleUseDialog: function,
	FeedStoreModel: any,
	FeedTree: any,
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
	stripTags: Function
}

// var __: Function;
declare var __csrf_token: string;

declare var __default_light_theme: string;
declare var __default_dark_theme: string;


declare var define: function;
declare var require: function(a, b)

declare var UtilityApp: {
	init: function
}

// declare var ElementUtils: ElementUtilsClass;
