/**
 * Pro-only options listed as locked, so users can see what Pro adds. Locked
 * options can never be selected.
 *
 * In free, the "More in Pro" header links to the pricing page. In Pro without a
 * valid license, the same locks read "Requires license" and open the License
 * Required dialog instead, since the user has usually bought Pro already.
 */
import { __ } from "@wordpress/i18n";
import { getContentGateData, isProAccess } from "./localized-data";
import { ConditionOption } from "../types";

const DEFAULT_UPGRADE_URL = "https://contentgate.net/pricing/";

/**
 * Get the link used by the "Upgrade to Pro" prompt.
 *
 * @returns {string} Pricing page URL (filterable on the PHP side).
 */
export const getUpgradeUrl = (): string =>
	getContentGateData("upgrade_url", DEFAULT_UPGRADE_URL);

/**
 * Whether this is Pro installed without a valid license.
 *
 * @returns {boolean} True only in Pro while unlicensed.
 */
export const isProUnlicensed = (): boolean =>
	Boolean(getContentGateData("license_pro", false)) && !isProAccess();

/** Window event Pro listens for to open the License Required dialog. */
export const LICENSE_REQUIRED_EVENT = "contentgate:license-required";

/**
 * Ask Pro to open the License Required dialog.
 */
export const requestLicense = (): void => {
	window.dispatchEvent(new CustomEvent(LICENSE_REQUIRED_EVENT));
};

/**
 * Click handler for upgrade links: in unlicensed Pro it opens the dialog instead of the pricing page.
 *
 * @param {{ preventDefault: () => void }} event Click event.
 */
export const handleUpgradeClick = (event: { preventDefault: () => void }): void => {
	if (isProUnlicensed()) {
		event.preventDefault();
		requestLicense();
	}
};

/**
 * Get the header of the boxes listing locked options.
 *
 * @returns {string} "More in Pro", or "Requires license" in unlicensed Pro.
 */
export const getLockedGroupLabel = (): string =>
	isProUnlicensed()
		? __("Requires license", "contentgate")
		: __("More in Pro", "contentgate");

/**
 * Get the label of upgrade links and buttons.
 *
 * @returns {string} "Upgrade to Pro", or "Activate License" in unlicensed Pro.
 */
export const getUpgradeLabel = (): string =>
	isProUnlicensed()
		? __("Activate License", "contentgate")
		: __("Upgrade to Pro", "contentgate");

/**
 * Get the screen-reader hint for upgrade links.
 *
 * @returns {string} Where the link leads.
 */
export const getUpgradeHint = (): string =>
	isProUnlicensed()
		? __("(opens the license dialog)", "contentgate")
		: __("(opens the pricing page in a new tab)", "contentgate");

/**
 * Get the Pro-only conditions to list as locked.
 *
 * @returns {ConditionOption[]} Locked conditions, or an empty list when Pro is active.
 */
export const getLockedProConditionOptions = (): ConditionOption[] => {
	if (isProAccess()) {
		return [];
	}

	return [
		{
			value: "user_registered_date",
			label: __("User Registered Date", "contentgate"),
			type: "date",
			locked: true,
		},
		{
			value: "access_period",
			label: __("Registration Period", "contentgate"),
			type: "period",
			locked: true,
		},
		{
			value: "email_domain",
			label: __("Email Domain", "contentgate"),
			type: "text",
			locked: true,
		},
		{
			value: "post_count",
			label: __("Min. Public Posts", "contentgate"),
			type: "number",
			locked: true,
		},
		{
			value: "capabilities",
			label: __("Capabilities", "contentgate"),
			type: "multiselect",
			locked: true,
		},
	];
};

/**
 * Get the Pro-only content types to list as locked.
 *
 * @returns {ConditionOption[]} Locked content types, or an empty list when Pro is active.
 */
export const getLockedProContentTypeOptions = (): ConditionOption[] => {
	if (isProAccess()) {
		return [];
	}

	return [
		{
			value: "post_types",
			label: __("Post Type", "contentgate"),
			type: "content",
			locked: true,
		},
		{
			value: "taxonomy",
			label: __("Taxonomy", "contentgate"),
			type: "content",
			locked: true,
		},
		{
			value: "menu_items",
			label: __("Menu Items", "contentgate"),
			type: "content",
			locked: true,
		},
		{
			value: "custom_uri",
			label: __("Custom URI", "contentgate"),
			type: "content",
			locked: true,
		},
	];
};
