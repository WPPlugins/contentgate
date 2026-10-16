import { ComponentType } from "react";
import { Rule } from "./types";

type DateRangeInputProps = {
	value: string;
	onChange: (newValue: any) => void;
	disabled: boolean;
};

type PeriodInputProps = {
	value?: { select: string; input: string } | string;
	onChange: (newValue: any) => void;
	disabled: boolean;
};

type TaxonomyInputProps = {
	value: any;
	onChange: (newValue: any) => void;
};

type CustomURIInputProps = {
	value: [string, boolean];
	onChange: (newValue: [string, boolean]) => void;
};

type SettingsTabContentProps = {
	rule: Rule;
	onRuleUpdate?: (updatedRule: Rule) => void;
	onGoBack: () => void;
	isToggling: boolean;
	onSavingChange?: (isSaving: boolean) => void;
};

export const DateRangeInput: ComponentType<DateRangeInputProps> | null = null;
export const PeriodInput: ComponentType<PeriodInputProps> | null = null;
export const TaxonomyInput: ComponentType<TaxonomyInputProps> | null = null;
export const CustomURIInput: ComponentType<CustomURIInputProps> | null = null;
export const SettingsTabContent: ComponentType<SettingsTabContentProps> | null =
	null;
