/**
 * Utility functions for filtering condition options
 */
import { __ } from "@wordpress/i18n";
import { getContentGateData, isProAccess } from "./localized-data";
import { ConditionOption } from "../types";

/**
 * Get condition options based on condition position
 *
 * @param {boolean} isFirstCondition - Whether this is the first condition
 * @param {string|null} currentValue - Current selected value (for select field to include current option)
 * @param {boolean} forSelectField - Whether this is for the select field (true) or dropdown (false)
 * @returns {Array} Array of condition options
 */
export const getConditionOptions = (
	isFirstCondition = false,
	currentValue = null,
	forSelectField = false,
) => {
	// Get condition options from localized data
	const defaultValue: ConditionOption[] = [
		{
			value: "roles",
			label: __("Roles", "contentgate"),
			type: "multiselect",
		},
		{
			value: "user_state",
			label: __("User State", "contentgate"),
			type: "checkbox",
		},
		...(isProAccess()
			? [
					{
						value: "user_registered_date",
						label: __("User Registered Date", "contentgate"),
						type: "date",
					},
					{
						value: "access_period",
						label: __("Registration Period", "contentgate"),
						type: "period",
					},
					{
						value: "email_domain",
						label: __("Email Domain", "contentgate"),
						type: "text",
					},
					{
						value: "post_count",
						label: __("Min. Public Posts", "contentgate"),
						type: "number",
					},
					{
						value: "capabilities",
						label: __("Capabilities", "contentgate"),
						type: "multiselect",
					},
				]
			: []),
	];
	const allOptions: ConditionOption[] = getContentGateData(
		"condition_options",
		defaultValue,
	);

	return allOptions;
};
