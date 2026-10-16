interface TinyMCETheme {
	resizeTo?: (width: number | null, height: number) => void;
}

export interface TinyMCEEditor {
	getContent: () => string;
	setContent: (content: string) => void;
	execCommand: (command: string, ui: boolean, value?: any) => void;
	on: (event: string, callback: () => void) => void;
	off: (event: string, callback: () => void) => void;
	theme?: TinyMCETheme;
	save: () => void;
	dispatch: (event: string) => void;
}

// Extend Window interface for localized data
declare global {
	interface Window {
		jQuery: any;
		_CONTENTGATE_DASHBOARD_?: ContentGateDashboardType;
		contentgate_localized_data?: ContentGateLocalizedData;
		wp?: {
			editor?: {
				initialize: (editorId: string, settings: any) => void;
				getContent: (editorId: string) => string;
				remove: (editorId: string) => void;
			};
		};
		tinymce?: {
			get: (editorId: string) => TinyMCEEditor | null;
		};
		flatpickr?: any;
	}
}

export const _CONTENTGATE_DASHBOARD_: ContentGateDashboardType = (window as any)
	._CONTENTGATE_DASHBOARD_;

export type ContentGateLocalizedData = {
	condition_options: ConditionOption[];
	smart_tags: Record<string, string>[];
	[key: string]: any;
};

export type ContentGateDashboardType = {
	assetsURL: string;
	cgRestApiNonce: string;
	version: string;
	conditionOpen: boolean;
};

export type RulesData = {
	success: boolean;
	rules: Rule[];
	message?: string;
};

export type Rule = {
	id: number;
	title: string;
	content: Record<string, any>;
	enabled: boolean;
	access_control: string;
	action_type: string;
	redirect_url: string;
	local_page: string;
	logic_map: LogicGroup;
	target_contents: ContentTarget[];
	is_global: boolean;
	created_at: string;
	is_default: boolean;
	[key: string]: any;
};

// Action type
export type Action = {
	id: string;
	type: string;
	label?: string;
	message?: string;
	redirect_url?: string;
	access_control?: string;
	local_page?: string;
	shortcode?: { tag: string; args: string };
	[key: string]: any;
};

// ContentTarget type
export type ContentTarget = {
	id: string;
	type: string;
	taxonomy?: string;
	value?: any;
	[key: string]: any;
};

// LogicGroup type
export type LogicGroup = {
	id: string;
	type: string;
	conditions: any[];
	logic_gate?: string;
};

// Condition type
export type Condition = {
	id: string;
	type: "condition";
	condition_type: string;
	operator?: string;
	value?: any;
	field?: string;
	[key: string]: any;
};

// Condition option for dropdown
export type ConditionOption = {
	label: string;
	value: string;
	type: string;
	operator_label?: string;
	placeholder?: string;
	disabled?: boolean;
	locked?: boolean;
};

export type GroupCondition = {
	type: "group";
	id: string;
	group: LogicGroup;
};

export type ValueCondition = {
	type: "condition";
	id: string;
	value: string;
	label: string;
	inputType: string;
	operator: string;
	conditionValue: string | string[] | Record<string, any>;
};

export type ConditionType = GroupCondition | ValueCondition;

export type ConditionDropdownGroup = {
	group: string;
	options: ConditionOption[];
	isPro?: boolean;
};
