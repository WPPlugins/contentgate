import apiFetch from "@wordpress/api-fetch";
import {
	_CONTENTGATE_DASHBOARD_,
	ContentGateDashboardType,
	Rule,
	RulesData,
} from "../types";

/* global _CONTENTGATE_DASHBOARD_ */
const { cgRestApiNonce } = _CONTENTGATE_DASHBOARD_ as ContentGateDashboardType;

const base = "contentgate/v1/";
const urls = {
	rules: base + "restrictions",
	getRule: (id: number | string) => base + `restrictions/${id}`,
	createRule: base + "restrictions",
	toggleStatus: (id: number | string) =>
		base + `restrictions/${id}/toggle-status`,
	updateRule: (id: number | string) => base + `restrictions/${id}`,
	duplicateRule: (id: number | string) =>
		base + `restrictions/${id}/duplicate`,
	deleteRule: (id: number | string) => base + `restrictions/${id}`,
	saveGeneralSettings: base + "restrictions/general-settings",
	updateConditionOpenStatus:
		base + "restrictions/update-condition-open-status",
};

export const getAllRules = (): Promise<RulesData> => {
	return apiFetch<RulesData>({
		path: urls.rules,
		method: "GET",
		headers: {
			"X-WP-Nonce": cgRestApiNonce,
		},
	});
};

export const getRule = (id: number | string): Promise<Rule> => {
	return apiFetch<Rule>({
		path: urls.getRule(id),
		method: "GET",
		headers: {
			"X-WP-Nonce": cgRestApiNonce,
		},
	});
};

export const createRule = (title: string): Promise<Rule> => {
	return apiFetch<Rule>({
		path: urls.createRule,
		method: "POST",
		headers: {
			"X-WP-Nonce": cgRestApiNonce,
		},
		data: {
			title,
		},
	});
};

export const toggleRuleStatus = (
	id: number | string,
	enabled: boolean,
): Promise<Rule> => {
	return apiFetch<Rule>({
		path: urls.toggleStatus(id),
		method: "POST",
		headers: {
			"X-WP-Nonce": cgRestApiNonce,
		},
		data: {
			enabled,
		},
	});
};

export const updateRule = (
	id: number | string,
	data: Partial<Rule>,
): Promise<Rule> => {
	return apiFetch<Rule>({
		path: urls.updateRule(id),
		method: "POST",
		headers: {
			"X-WP-Nonce": cgRestApiNonce,
		},
		data,
	});
};

export const duplicateRule = (id: number | string): Promise<Rule> => {
	return apiFetch<Rule>({
		path: urls.duplicateRule(id),
		method: "POST",
		headers: {
			"X-WP-Nonce": cgRestApiNonce,
		},
	});
};

export const deleteRule = (
	id: number | string,
	force = false,
): Promise<{ success: boolean; message: string }> => {
	return apiFetch<{ success: boolean; message: string }>({
		path: urls.deleteRule(id) + (force ? "?force=true" : ""),
		method: "DELETE",
		headers: {
			"X-WP-Nonce": cgRestApiNonce,
		},
	});
};

export const saveGeneralSettings = (
	message: string,
	usageTracking: boolean,
): Promise<{ success: boolean; message: string }> => {
	return apiFetch<{ success: boolean; message: string }>({
		path: urls.saveGeneralSettings,
		method: "POST",
		headers: {
			"X-WP-Nonce": cgRestApiNonce,
		},
		data: {
			message,
			usage_tracking: usageTracking,
		},
	});
};

export const updateConditionOpenStatus = (): Promise<{ success: boolean }> => {
	return apiFetch<{ success: boolean }>({
		path: urls.updateConditionOpenStatus,
		method: "POST",
		headers: {
			"X-WP-Nonce": cgRestApiNonce,
		},
	});
};
